# rkj-wykresix – jak odpalić

## Start

```bash
cd projekt/rkj-wykresix
git pull origin main
composer install
symfony serve -d
```

Strona: http://127.0.0.1:8000

Logowanie bierze userów z bazy (encja `User`, login = email), więc baza MySQL musi działać i mieć wykonane migracje:

```bash
symfony console doctrine:migrations:migrate
```

Stop serwera: `symfony server:stop`

## Linki

| Link | Co tam jest |
|------|-------------|
| `/` | Logowanie (zalogowany → przekierowanie na `/sheet`) |
| `/sheet` | Arkusz, strona po zalogowaniu |
| `/logout` | Wylogowanie (dopisz do adresu) |
| `/_profiler` | Debug Symfony (tylko dev) |

Wszystkie route'y: `symfony console debug:router`

## Problemy

- Widzisz „Welcome to Symfony” zamiast logowania → masz stary kod, zrób `git pull origin main`.
- Błąd → sprawdź `var/log/dev.log` albo `/_profiler`.
