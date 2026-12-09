# Wykresix

Wykresix to aplikacja internetowa do zapisywania pomiarów i oglądania ich zmian na wykresie. Można w niej śledzić dowolną wielkość, na przykład wagę, obwód bicepsa, wzrost dziecka albo liczbę pompek.

Każda mierzona wielkość ma własny skoroszyt z jedną jednostką (np. kg, cm). Do skoroszytu dodaje się pomiary składające się z daty, wartości i opcjonalnej notatki. Aplikacja rysuje z nich wykres, pozwala ustawić cel i udostępnić skoroszyt innym osobom przez link, tylko do wglądu.

Aplikacja tylko zapisuje i pokazuje dane. Nie interpretuje pomiarów i nie daje porad zdrowotnych ani treningowych.

## Technologie

- PHP 8.4, Symfony 8.1, Twig
- Doctrine ORM i migracje Doctrine
- MySQL 8

## Uruchomienie

Wymagania: PHP 8.4, Composer, Symfony CLI i działający serwer MySQL.

1. Pobierz kod i zainstaluj zależności:

   ```bash
   git pull origin main
   composer install
   ```

2. Utwórz plik `.env.local` w katalogu projektu i wpisz dane swojej bazy.

   ```
   DATABASE_URL="mysql://root:@127.0.0.1:3306/wykresix?serverVersion=8.4.3&charset=utf8mb4"
   ```

3. Utwórz bazę i tabele:

   ```bash
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate
   ```

4. Uruchom serwer:

   ```bash
   symfony serve -d
   ```

   Aplikacja będzie dostępna pod adresem http://127.0.0.1:8000. Serwer zatrzymasz poleceniem `symfony server:stop`.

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

## Wygląd stron (CSS)

Zanim zrobisz nową stronę, przeczytaj [assets/styles/README.md](assets/styles/README.md): jakich klas Bootstrapa używać i gdzie pisać własny CSS.

## Rozwiązywanie problemów

- Zamiast logowania widać stronę „Welcome to Symfony”: masz stary kod, wykonaj `git pull origin main`.
- Błąd połączenia z bazą: sprawdź `DATABASE_URL` w `.env.local` i czy MySQL działa.
