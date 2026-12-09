# Do zrobienia w bazie: reset hasła („Nie pamiętasz hasła?”)

Reset hasła działa na SymfonyCasts ResetPasswordBundle. Encja `ResetPasswordRequest.php` jest już wygenerowana, ale brakuje jej tabeli. Bez niej reset kończy się błędem `Table 'reset_password_request' doesn't exist`.

1. W `ResetPasswordRequest.php`, przy polu `$user`, dodaj `onDelete: 'CASCADE'`:
   ```php
   #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
   ```
   Bez tego usunięcie konta z aktywnym linkiem resetu wywali się na kluczu obcym.
2. Pola `resetTokenHash` i `resetTokenExpiresAt` w `User` nie są już używane. Usuń je albo zostaw, jak wolisz.
3. Wygeneruj migrację, przejrzyj ją i odpal:
   ```bash
   php bin/console make:migration
   php bin/console doctrine:migrations:migrate
   ```
4. Sprawdź: `php bin/phpunit --filter ResetPassword` (wcześniej raz `doctrine:migrations:migrate --env=test -n`).
