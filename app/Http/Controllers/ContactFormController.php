<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ContactFormMessage;
use App\Services\TelegramAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

final class ContactFormController extends Controller
{
    private const RECIPIENT = 'info@ridnavira.com.ua';

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'website' => ['prohibited'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s]{7,40}$/'],
            'city' => ['nullable', 'string', 'max:120'],
            'organization' => ['nullable', 'string', 'max:190'],
            'topic' => [
                'required',
                Rule::in([
                    'membership',
                    'community',
                    'ritual',
                    'event',
                    'cooperation',
                    'other',
                ]),
            ],
            'message' => ['required', 'string', 'min:20', 'max:4000'],
            'consent' => ['accepted'],
        ], [
            'website.prohibited' => 'Повторіть спробу без автозаповнення форми.',
            'name.required' => 'Вкажіть ім’я та прізвище.',
            'name.min' => 'Ім’я та прізвище мають містити щонайменше 2 символи.',
            'email.required' => 'Вкажіть електронну пошту.',
            'email.email' => 'Вкажіть коректну електронну адресу.',
            'phone.regex' => 'Вкажіть коректний номер телефону.',
            'topic.required' => 'Оберіть тему звернення.',
            'topic.in' => 'Оберіть тему звернення зі списку.',
            'message.required' => 'Напишіть текст звернення.',
            'message.min' => 'Текст звернення має містити щонайменше 20 символів.',
            'message.max' => 'Текст звернення не може перевищувати 4000 символів.',
            'consent.accepted' => 'Потрібно погодитися на обробку вказаних даних.',
        ]);

        $topicLabels = [
            'membership' => 'Вступ до Духовного центру',
            'community' => 'Створення або приєднання громади',
            'ritual' => 'Проведення обряду чи святодії',
            'event' => 'Лекція, зустріч або інший захід',
            'cooperation' => 'Співпраця',
            'other' => 'Інше питання',
        ];

        $validated['topic_label'] = $topicLabels[$validated['topic']];
        $validated['submitted_at'] = now()->format('d.m.Y H:i');
        $validated['source_url'] = route('contact');
        $validated['ip'] = (string) $request->ip();

        if (! $this->sendMail($validated)) {
            return response()->json([
                'sent' => false,
                'message' => 'Не вдалося надіслати звернення. Спробуйте пізніше або напишіть на '.self::RECIPIENT.'.',
            ], 503);
        }

        $details = [
            'Тема' => $validated['topic_label'],
            'Надіслано' => now()->timezone('Europe/Kyiv')->format('d.m.Y H:i'),
            'Ім’я' => $validated['name'],
            'Електронна пошта' => $validated['email'],
            'Телефон' => $validated['phone'] ?? null,
            'Місто' => $validated['city'] ?? null,
            'Організація' => $validated['organization'] ?? null,
            'Повідомлення' => $validated['message'],
        ];
        app(TelegramAlerts::class)->enqueue('contact:'.Str::uuid(), '✉️ Нове звернення з сайту', array_filter($details, filled(...)));

        return response()->json([
            'sent' => true,
            'message' => 'Поштовий сервер прийняв звернення для Управи. Відповідь надійде на вказану електронну пошту.',
        ]);
    }

    private function sendMail(array $data): bool
    {
        $primary = config('mail.default');
        if (in_array(config("mail.mailers.{$primary}.transport"), ['log', 'array'], true)) {
            // Never relay development or test messages to the real mailbox.
            if (! app()->isProduction()) {
                Log::warning('Contact mail disabled outside production.', ['mailer' => $primary]);

                return false;
            }

            $primary = 'local_smtp';
        }

        foreach (array_unique([$primary, 'local_smtp']) as $mailer) {
            try {
                $sent = Mail::mailer($mailer)->to(self::RECIPIENT)->send(new ContactFormMessage($data));
            } catch (Throwable $exception) {
                Log::warning('Contact mail failed.', [
                    'mailer' => $mailer,
                    'error' => $exception::class,
                    'code' => $exception->getCode(),
                ]);

                continue;
            }

            // A listener can cancel delivery. Do not bypass it by retrying.
            if ($sent === null) {
                Log::warning('Contact mail cancelled.', ['mailer' => $mailer]);

                return false;
            }

            Log::info('Contact mail accepted.', ['mailer' => $mailer, 'message_id' => $sent->getMessageId()]);

            return true;
        }

        return false;
    }
}
