# Consultor de entradas (VividSeats / SeatGeek)

PHP 8.1+. Recibe la URL de un evento y muestra entradas agrupadas por sector, fila y precio.

## Instalación

```bash
composer install
cp config.example.php config.php
```

Edita `config.php` si tienes claves de API.

| Clave | Uso |
|-------|-----|
| `seatgeek_client_id` | Metadatos del evento |
| `vividseats_api_key` / `vividseats_partner_id` | Feed partner (opcional) |

## Uso

**Consola**

```bash
php cli.php "https://seatgeek.com/aladdin-tickets/theater/2026-07-15-2-pm/18119434"
php cli.php "https://www.vividseats.com/.../production/6204797" --quantity=2
php cli.php "https://seatgeek.com/.../18119434" --demo
```

**Web**

```bash
php -S localhost:8080
```

Abre http://localhost:8080

## Tests

```bash
composer test
```

## Estructura

```
lib/       Parsers, HTTP, agrupación
data/      JSON de respaldo
cli.php    Consola
index.php  Web
tests/     PHPUnit
```

## Notas

- VividSeats y SeatGeek suelen bloquear peticiones automáticas; si falla la web se usan los JSON de `data/`.
- La API pública de SeatGeek no incluye listado completo sector/fila/precio.
- `quantity` se añade a la URL (`?quantity=N`); en modo `--demo` la tabla no cambia.

## URLs de prueba

- VividSeats Hamilton — production `6204797`
- SeatGeek Aladdin — evento `18119434`
