# Wykresix

Wykresix to aplikacja internetowa do zapisywania pomiarów i oglądania ich zmian na wykresie. Można w niej śledzić dowolną wielkość, na przykład wagę, obwód bicepsa, wzrost dziecka albo liczbę pompek.

Każda mierzona wielkość ma własny skoroszyt z jedną jednostką (np. kg, cm). Do skoroszytu dodaje się pomiary składające się z daty, wartości i opcjonalnej notatki. Aplikacja rysuje z nich wykres, pozwala ustawić cel i udostępnić skoroszyt innym osobom przez link, tylko do wglądu.

Aplikacja tylko zapisuje i pokazuje dane. Nie interpretuje pomiarów i nie daje porad zdrowotnych ani treningowych.

## Technologie

- PHP 8.4, Symfony 8.1, Twig
- Doctrine ORM i migracje Doctrine
- MySQL 8

## Uruchomienie

Potrzebujesz: PHP 8.4, Composer, [Symfony CLI](https://symfony.com/download) i MySQL 8 (np. z XAMPP, MAMP albo Dockera). Przed startem włącz MySQL.

Wszystkie komendy wpisuj w terminalu, w katalogu projektu.

### 1. Pobierz projekt

```bash
git clone https://github.com/jasiu12345678/rkj-wykresix.git
cd rkj-wykresix
composer install
```

Masz już projekt? Zamiast `git clone` zrób `git pull origin main`, a potem `composer install`.

### 2. Utwórz plik `.env.local`

W głównym katalogu projektu utwórz plik `.env.local` i wklej:

```
DATABASE_URL="mysql://root:@127.0.0.1:3306/wykresix?serverVersion=8.4.3&charset=utf8mb4"
MAILER_DSN=smtp://LOGIN:HASLO@sandbox.smtp.mailtrap.io:2525
DEFAULT_URI=http://127.0.0.1:8000
```

- `DATABASE_URL`: dane do Twojej bazy. Format: `mysql://UŻYTKOWNIK:HASŁO@127.0.0.1:3306/wykresix?...`. Jeśli root nie ma hasła, zostaw jak jest.
- `MAILER_DSN`: skrzynka testowa na maile (np. reset hasła). Poproś o zaproszenie do Mailtrap Sandbox projektu. Potem w Mailtrap wejdź w Sandboxes → skrzynka projektu → Integration → SMTP i wpisz w miejsce `LOGIN` i `HASLO` dane stamtąd.
- `DEFAULT_URI`: adres aplikacji, używany w linkach w mailach. Zmień, jeśli serwer działa na innym porcie (np. `http://127.0.0.1:8001`).

Hasła wpisuj tylko do `.env.local`, nigdy do `.env`. Plik `.env` trafia do repo, a `.env.local` nie.

### 3. Utwórz bazę i tabele

```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n
```

Po każdym `git pull` uruchom ponownie `php bin/console doctrine:migrations:migrate -n`. Jeśli ktoś dodał nowe tabele, ta komenda je utworzy.

### 4. Uruchom aplikację

```bash
symfony serve -d
```

Aplikacja działa pod adresem http://127.0.0.1:8000. Zatrzymasz ją komendą `symfony server:stop`.

### 5. Uruchom workera (w drugim terminalu)

```bash
php bin/console messenger:consume async scheduler_default -vv
```

Worker wysyła maile i raz dziennie usuwa nieaktywne konta. Bez niego **żaden mail nie wyjdzie**, bo aplikacja tylko odkłada maile do kolejki w bazie, a wysyła je dopiero worker. Terminal z workerem zostaw otwarty. Po zmianie `.env.local` zatrzymaj workera (Ctrl+C) i uruchom go jeszcze raz.

### 6. Sprawdź, czy działa

1. Wejdź na http://127.0.0.1:8000/register i załóż konto. Możesz podać zmyślony adres, bo maile z Mailtrap Sandbox nie trafiają do prawdziwych ludzi.
2. Wyloguj się, na stronie logowania wybierz reset hasła i podaj adres konta.
3. Mail z linkiem pojawi się w Mailtrap. Kliknij link i ustaw nowe hasło.

## Jak korzystać

1. **Załóż konto.** Na stronie logowania wybierz „Załóż konto”, podaj e-mail i dwa razy hasło (minimum 8 znaków), zaakceptuj politykę prywatności.
2. **Zaloguj się.** Po zalogowaniu zobaczysz listę swoich skoroszytów.
3. **Utwórz skoroszyt.** Kliknij „+”, wpisz nazwę (np. „Waga”), jednostkę (np. „kg”) i opcjonalnie cel.
4. **Dodawaj pomiary.** W skoroszycie wpisz datę (domyślnie dzisiejsza), wartość i ewentualnie notatkę, a potem kliknij „Dodaj pomiar”. Pomiar od razu pojawi się na liście i na wykresie.
5. **Przeglądaj wykres.** Pola „od” i „do” zawężają zakres dat. Wykres można przybliżać kółkiem myszy lub dwoma palcami i przesuwać na boki.
6. **Edytuj i usuwaj.** Ikona ołówka przy pomiarze pozwala go poprawić (Enter zapisuje, Esc anuluje). Ikona kosza usuwa pomiar po potwierdzeniu.
7. **Udostępnij.** W ustawieniach skoroszytu włącz udostępnianie i skopiuj link. Osoba z linkiem może tylko oglądać dane.
8. **Konto.** Na stronie konta zmienisz hasło i język. Aby usunąć konto, napisz do wsparcia z adresu konta. Konta nieużywane przez 6 miesięcy są usuwane automatycznie.

## Adresy w aplikacji

| Adres | Strona |
|-------|--------|
| `/` | Strona główna |
| `/login` | Logowanie |
| `/register` | Rejestracja |
| `/privacy` | Polityka prywatności |
| `/sheet` | Skoroszyty (wymaga zalogowania) |
| `/sheet/new` | Nowy skoroszyt (wymaga zalogowania) |
| `/sheet/account` | Konto (wymaga zalogowania) |
| `/logout` | Wylogowanie |

## Testy

Pierwszy raz utwórz bazę testową:

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test -n
```

Uruchamianie: `php bin/phpunit`

- Testy są w `tests/Controller/`, każdy to zapytanie HTTP (`WebTestCase`).
- Zalogowany użytkownik w teście: `use CreatesUser;`, potem `$client->loginUser($this->createUser());`.
- Nowa strona: dopisz jej adres do `AccessControlTest` (publiczna albo chroniona).

## Usuwanie nieaktywnych kont

Konta bez logowania od 6 miesięcy (razem ze skoroszytami i pomiarami) usuwa komenda:

```bash
php bin/console app:users:delete-inactive --dry-run   # tylko pokazuje, kogo usunąć
php bin/console app:users:delete-inactive             # usuwa
```

Datę ostatniego logowania zapisuje `src/EventListener/LastLoginListener.php`.

Automatycznie odpala się codziennie o 3:00 (Symfony Scheduler), ale tylko gdy działa worker:

```bash
php bin/console messenger:consume scheduler_default
```

Plan zadań podejrzysz przez `php bin/console debug:scheduler`.

## Wygląd stron (CSS)

Zanim zrobisz nową stronę, przeczytaj [assets/styles/README.md](assets/styles/README.md): jakich klas Bootstrapa używać i gdzie pisać własny CSS.

## Rozwiązywanie problemów

- Zamiast logowania widać stronę „Welcome to Symfony”: masz stary kod, wykonaj `git pull origin main`.
- Błąd połączenia z bazą: sprawdź `DATABASE_URL` w `.env.local` i czy MySQL działa.
- `Table '...' doesn't exist`: brakuje tabel z nowych migracji. Uruchom `php bin/console doctrine:migrations:migrate -n`.
- Mail nie dochodzi do Mailtrap: sprawdź, czy worker z kroku 5 działa i czy reset robisz dla adresu, który ma konto. Dla nieistniejącego adresu aplikacja celowo nic nie wysyła, ale i tak pokazuje „sprawdź skrzynkę”.
- Link w mailu prowadzi na `http://localhost/...` i nie działa: ustaw `DEFAULT_URI` w `.env.local` (krok 2) i zrestartuj workera.
- „Zbyt wiele nieudanych prób logowania”: po 5 złych hasłach konto jest blokowane na 15 minut. Lokalnie odblokujesz je komendą `php bin/console cache:pool:clear cache.rate_limiter`.
