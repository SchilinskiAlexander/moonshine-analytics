# moonshine-analytics

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Auswertungen für den MoonShine-Shop (`schilinskialexander/moonshine-shop`) in [MoonShine](https://getmoonshine.app) v5 (Laravel 13). Diagramme mit [`moonshine/apexcharts`](https://github.com/moonshine-software/apexcharts).

![moonshine-analytics: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-analytics/main/docs/images/analytics.png)

![moonshine-analytics: Bildschirmfoto 2](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-analytics/main/docs/images/analytics-sales.png)

## Seiten (Menü „Auswertungen“)

| Seite | Inhalt |
|---|---|
| Übersicht | Umsatz heute, Monat, Jahr mit Vergleich, Umsatz der letzten 12 Monate gegen das Vorjahr, offene Zahlungen, neueste Bestellungen, Bausteine anderer Plugins |
| Umsatz & Bestellungen | Brutto, netto, Anzahl, Ø Bestellwert, Verlauf mit Vorjahr, Stornoquote, Erstattungen, Status-Verteilung |
| Zahlungen | Betrag und Anzahl je Zahlart, offene und überfällige Zahlungen, fehlgeschlagene Zahlungen |
| Produkte & Kategorien | Bestseller, Umsatz je Haupt- und Unterkategorie, Saisonverlauf, Produktarten, Gutscheine |
| Kunden | Neu- und Stammkunden, Wiederkaufrate, Top-Kunden, Gast- und Kontobestellungen, Länder |
| Steuer & Export | Umsatzsteuer je Steuersatz und Monat aus den Rechnungen, CSV-Exporte |

Alle Seiten außer der Übersicht haben eine Zeitraumauswahl (Voreinstellungen oder Von/Bis) und eine Gruppierung nach Tag, Woche, Monat oder Jahr. Verglichen wird mit der Vorperiode (bei Monat, Quartal und Jahr kalendergleich, z. B. 1.–18. November gegen 1.–18. Oktober) und mit dem Vorjahr.

### Begriffe

- **Umsatz**: bezahlte Bestellungen nach Zahlungsdatum, abzüglich Erstattungen nach Erstattungsdatum. Der Steueranteil einer Erstattung wird anteilig zur Bestellung berechnet.
- **Bestellwert**: aufgegebene Bestellungen nach Bestelldatum ohne Stornos und fehlgeschlagene Bestellungen.
- **Kunde**: Kundenkonto, bei Gastbestellungen die E-Mail-Adresse. Neukunde = erste bezahlte Bestellung im Zeitraum.
- **Umsatzsteuer**: aus Rechnungen und Stornorechnungen nach Rechnungsdatum (benötigt `moonshine-invoices`).

### CSV-Exporte

`/admin/auswertungen/export/{orders|invoices|tax}` mit denselben Zeitraum-Parametern wie die Seiten. UTF-8 mit BOM, Semikolon, Dezimalkomma, direkt in Excel lesbar. Nur für angemeldete Admins.

## Installation

```bash
composer require schilinskialexander/moonshine-analytics
```

Die Übersicht als Startseite des Admins in `config/moonshine.php` eintragen:

```php
'pages' => [
    'dashboard' => \SchilinskiAlexander\MoonShineAnalytics\MoonShine\Pages\DashboardPage::class,
],
```

### Konfiguration

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `first_year` (`ANALYTICS_FIRST_YEAR`) | 2021 | Beginn des Zeitraums „Alles“ |
| `overdue_after_days` (`ANALYTICS_OVERDUE_AFTER_DAYS`) | 14 | ab wann unbezahlte Bestellungen überfällig sind |
| `cache_minutes` (`ANALYTICS_CACHE_MINUTES`) | 10 | Zwischenspeicher der Auswertungen, 0 = aus |

### Erweiterung der Übersicht

Andere Plugins können Bausteine auf der Übersicht anzeigen. Dazu eine Klasse mit `SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget` anlegen und mit dem Tag `moonshine-analytics.dashboard` registrieren:

```php
$this->app->tag([MeinWidget::class], 'moonshine-analytics.dashboard');
```

### Veröffentlichen (optional)

```bash
php artisan vendor:publish --tag=moonshine-analytics-config
php artisan vendor:publish --tag=moonshine-analytics-lang
php artisan vendor:publish --tag=moonshine-analytics-views
```

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | erforderlich |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.de.md) | Übersetzbare Felder, Slugs und Sprachpräfixe | erforderlich |
| [moonshine-invoices](https://github.com/SchilinskiAlexander/moonshine-invoices/blob/main/README.de.md) | PDF-Rechnungen und Stornorechnungen | optional |
| [moonshine-commissions](https://github.com/SchilinskiAlexander/moonshine-commissions/blob/main/README.de.md) | Umsatzbeteiligung mit monatlichen Abrechnungen | baut auf diesem Paket auf |
| [moonshine-crm](https://github.com/SchilinskiAlexander/moonshine-crm/blob/main/README.de.md) | Kundenakte, Notizen, Verlauf, Segmente und Aufgaben | optionale Anbindung |
| [moonshine-inventory](https://github.com/SchilinskiAlexander/moonshine-inventory/blob/main/README.de.md) | Lager mit Chargen, Bewegungen und Artikelimport | optionale Anbindung |
| [moonshine-pos](https://github.com/SchilinskiAlexander/moonshine-pos/blob/main/README.de.md) | Kasse: Rechnung am Handy erstellen und per Mail senden | optionale Anbindung |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
