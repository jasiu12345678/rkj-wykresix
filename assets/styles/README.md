# CSS w Wykresix: instrukcja dla piszących strony

## Jak to działa

- Bootstrap 5.3 ładuje się w `assets/app.js`, a po nim `assets/styles/app.css`.
- `app.css` **nie zmienia nazw klas Bootstrapa**. Nadpisuje tylko jego zmienne (`--bs-...`), więc zwykłe klasy same wyglądają jak w makiecie.
- Dokumentacja Bootstrapa dalej obowiązuje: https://getbootstrap.com/docs/5.3/
- Font IBM Plex leży lokalnie w `assets/fonts/`. Nie dodawaj Google Fonts.

## Klasy, których używasz

| Co | Klasa | Wygląd |
|---|---|---|
| Główna akcja | `btn btn-primary` | zielony, wysoki na 52px, pogrubiony |
| Akcja poboczna | `btn btn-outline-primary` / `btn-outline-secondary` | biały z czarną ramką |
| Pole formularza | `form-control`, `form-label` | 52px, czarna ramka |
| Checkbox | `form-check`, `form-check-input` | czarny po zaznaczeniu |
| Komunikat | `alert alert-success` / `alert-danger` | kolory z makiety |
| Układ | `row`, `col-*`, `d-flex`, `gap-*`, `mb-*`, `text-center`… | bez zmian |

Wszystko ma ostre rogi. Inne kolory przycisków (`btn-success`, `btn-danger`…) zostają standardowe z Bootstrapa.

Formularze Symfony (`form_row`) same dostają klasy Bootstrapa (`form_themes` w `config/packages/twig.yaml`).

## Nowa strona

```twig
{% extends 'sheet/sheet.html.twig' %}   {# strony po zalogowaniu; publiczne: 'base.html.twig' #}

{% block title %}Moje skoroszyty{% endblock %}

{% block body %}
    <h1>Moje skoroszyty</h1>
    <a href="{{ path('app_sheet_new') }}" class="btn btn-primary">Nowy skoroszyt</a>
{% endblock %}
```

Header, menu („Skoroszyty / Konto / Wyloguj”, widoczne tylko po zalogowaniu), footer i baner cookies są w `templates/base.html.twig`. Nie wklejaj ich do strony.

## Własny CSS strony

- Pisz go w osobnym pliku, np. `assets/styles/sheet.css`, i dodaj `import './styles/sheet.css';` w `assets/app.js`.
- Używaj własnych klas z prefiksem strony, np. `.sheet-list`, `.sheet-card`.
- **Nie** nadpisuj ogólnych selektorów (`a`, `.container`, `.btn`, `body`). Trafiają też w header i footer.
- **Nie** wklejaj `<style>` do szablonów Twig.
- Kolory bierz ze zmiennych zamiast wpisywać hex:

| Zmienna | Kolor | Do czego |
|---|---|---|
| `--wx-ink` | `#0A0A0A` | tekst, ramki przycisków |
| `--wx-line` | `#DADADA` | delikatne linie |
| `--wx-accent` | `#00D26A` | akcent (zielony) |
| `--wx-error` / `--wx-error-bg` | `#C4281C` / `#FDF1F0` | błędy |
| `--wx-success-bg` | `#E6FBEF` | sukces |

## Klasy zarezerwowane (rama strony, nie używaj)

`site-header`, `site-logo`, `site-nav`, `site-main`, `site-footer`, `cookie-banner`.
