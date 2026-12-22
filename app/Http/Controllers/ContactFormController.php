<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ContactFormMessage;
use App\Models\SiteSetting;
use App\Services\TelegramAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

final class ContactFormController extends Controller
{
    private const RECIPIENT = 'info@ridnavira.com.ua';

    public function __invoke(Request $request): JsonResponse
    {
        // Honeypot: return a neutral success response without sending anything.
        if ($request->filled('website')) {
            return response()->json([
                'message' => 'Ваше звернення прийнято.',
            ]);
        }

        $validated = $request->validate([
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

        $recipient = SiteSetting::read('contact_email', self::RECIPIENT);

        try {
            Mail::to($recipient)->send(new ContactFormMessage($validated));
        } catch (Throwable $primaryException) {
            report($primaryException);

            try {
                Mail::mailer('sendmail')->to($recipient)->send(new ContactFormMessage($validated));
            } catch (Throwable $fallbackException) {
                report($fallbackException);

                return response()->json([
                    'message' => 'Не вдалося надіслати звернення. Спробуйте ще раз трохи пізніше.',
                ], 500);
            }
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
            'message' => 'Звернення успішно надіслано Управі. Відповідь надійде на вказану електронну пошту.',
        ]);
    }
}
