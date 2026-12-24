<?php

namespace App\Services\Messaging;

use App\Models\MessageDelivery;
use App\Services\SettingService;

/** What staff chose per event: channels, SMS texts and the WhatsApp template name. Off by default. */
class MessageSettings
{
    private const GROUP = 'messaging';

    public function __construct(private SettingService $settings) {}

    /** @return array{label: string, values: list<string>, sms: bool, whatsapp: bool, en: string, bn: string, template: string} */
    public function event(string $event): array
    {
        $defaults = (array) config('messaging.events.'.$event);
        $saved = $this->settings->get(self::GROUP, $event, []);
        $saved = is_array($saved) ? $saved : [];

        return [
            'label' => $defaults['label'], 'values' => $defaults['values'],
            'sms' => (bool) ($saved['sms'] ?? false),
            'whatsapp' => (bool) ($saved['whatsapp'] ?? false),
            'en' => ($saved['en'] ?? '') ?: $defaults['en'],
            'bn' => ($saved['bn'] ?? '') ?: $defaults['bn'],
            'template' => ($saved['template'] ?? '') ?: 'egh_'.$event,
        ];
    }

    /** @return array<string, array{label: string, values: list<string>, sms: bool, whatsapp: bool, en: string, bn: string, template: string}> */
    public function all(): array
    {
        $events = [];
        foreach (array_keys((array) config('messaging.events')) as $event) {
            $events[$event] = $this->event($event);
        }

        return $events;
    }

    /** @param array{sms: bool, whatsapp: bool, en: ?string, bn: ?string, template: ?string} $values */
    public function save(string $event, array $values): void
    {
        $this->settings->set(self::GROUP, $event, $values, 'json');
    }

    public function isOn(string $event, string $channel): bool
    {
        return $this->event($event)[$channel === MessageDelivery::SMS ? 'sms' : 'whatsapp'];
    }

    /** @param array<string, string> $values */
    public function smsText(string $event, string $locale, array $values, string $stopUrl): string
    {
        $text = $this->event($event)[$locale === 'en' ? 'en' : 'bn'];
        // Longest names first, so ":name" never eats a part of another value.
        uksort($values, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        foreach ($values as $name => $value) {
            $text = str_replace(':'.$name, $value, $text);
        }

        return trim($text).' '.($locale === 'en' ? 'Stop' : 'বন্ধ করতে').': '.$stopUrl;
    }
}
