# regresjapoprzednichwcielen.pl

Statyczna strona SEO w Astro + Tailwind CSS dla domeny `regresjapoprzednichwcielen.pl`.

## Lokalne uruchomienie

```bash
npm install
npm run dev
```

Serwer developerski Astro uruchomi stronę lokalnie i poda adres w terminalu.

## Build produkcyjny

```bash
npm run build
```

Gotowe pliki statyczne zostaną wygenerowane w folderze `dist`.

## Podgląd buildu

```bash
npm run preview
```

## Wdrożenie na Hostinger

1. Uruchom `npm install`, a następnie `npm run build`.
2. Prześlij zawartość folderu `dist` do katalogu domeny, zwykle `public_html`.
3. Upewnij się, że pliki `.htaccess`, `robots.txt`, `sitemap.xml`, `favicon.svg` oraz katalog `backend/` są dostępne w głównym katalogu strony.
4. Po wdrożeniu sprawdź stronę pod adresem `https://regresjapoprzednichwcielen.pl`.

## Analityka i formularze

Strona używa centralnej analityki Instytutu Regresji:

- odsłony, kliknięcia, głębokość przewinięcia, źródło wejścia, ścieżkę i czas sesji zbiera lekki skrypt `/assets/ir-hub-track.js`,
- skrypt wysyła zdarzenia do własnego `/backend/analytics.php`; lokalny endpoint oczyszcza dane, dodaje przybliżoną lokalizację, podpisuje payload HMAC i dopiero wtedy przekazuje go do huba Instytutu,
- formularz kontaktowy wysyła kopię zgłoszenia do lokalnego endpointu `backend/lead.php`,
- dane formularza są podpisywane HMAC i szyfrowane po stronie huba. Pełny adres IP nie jest umieszczany w przesyłanym payloadzie ani zapisywany w raportach.

Sekretu nie wolno commitować do repozytorium ani umieszczać w `public_html`. Na serwerze utwórz trwały plik poza katalogiem wdrożenia:

```text
~/.private-analytics/regresjapoprzednichwcielen.php
```

Jako wzoru użyj `public/backend/lead-config.example.php`. Ustaw długi losowy sekret `ingest_key` i wpisz tę samą wartość w konfiguracji huba na `instytutregresji.pl`:

```php
'analytics' => [
  'ingest_keys' => [
    'regresjapoprzednichwcielen.pl' => 'TEN_SAM_DLUGI_LOSOWY_SEKRET',
  ],
],
```

Jeśli ruch z komputera właściciela nie ma trafiać do statystyk ani formularzy, dodaj jego publiczne IP do `excluded_ips` w prywatnym pliku konfiguracyjnym tej domeny. Wykluczenie ustawione bezpośrednio na `instytutregresji.pl` dotyczy ruchu obsługiwanego przez tę domenę, nie przez lokalny proxy satelity.

Można też wejść z tego komputera na:

```text
https://instytutregresji.pl/backend/analytics.php?action=exclude-self
```

Endpoint huba zapisze hash IP do listy wykluczeń dla ruchu Instytutu. Pełny adres IP nie jest zapisywany w raportach analitycznych.

## Google Search Console i indeksacja

1. Dodaj domenę jako usługę typu `Domena` w Google Search Console i potwierdź własność rekordem TXT w DNS.
2. Wyślij mapę `https://regresjapoprzednichwcielen.pl/sitemap.xml` i sprawdź, czy ma status `Sukces`.
3. W Inspekcji adresu URL wykonaj test wersji opublikowanej dla strony głównej oraz najważniejszych podstron, a następnie poproś o indeksację.
4. Sprawdź raporty `Indeksowanie stron`, `Ręczne działania` i `Problemy dotyczące bezpieczeństwa`.
5. Nie włączaj blokowania całych krajów, w szczególności USA. Googlebot często pobiera strony z adresów IP rozpoznawanych jako amerykańskie.

Adresy priorytetowe do inspekcji po wdrożeniu:

```text
https://regresjapoprzednichwcielen.pl/
https://regresjapoprzednichwcielen.pl/czym-jest-regresja-poprzednich-wcielen/
https://regresjapoprzednichwcielen.pl/regresja-do-poprzedniego-zycia/
https://regresjapoprzednichwcielen.pl/regresja-lbl/
https://regresjapoprzednichwcielen.pl/baza-wiedzy/
https://regresjapoprzednichwcielen.pl/faq/
https://regresjapoprzednichwcielen.pl/kontakt/
```

## Edycja treści

Główne dane kontaktowe, domeny, CTA i linki znajdują się w:

```text
src/content/siteData.ts
```

Treści podstron znajdują się w katalogu:

```text
src/pages
```
