# Safarly

[Open the interactive demo](https://sufyanjunaid.github.io/Safarly/)

Safarly is a travel planning database project built with PHP, MariaDB, CSS and JavaScript. Explore flights, hotels and packages, compare provider links, choose a display currency and save travel requests.

## Two ways to run Safarly

- **GitHub Pages** runs an educational browser demo. Trip plans and favorites stay on the current device. It uses sample catalog data and a dated exchange-rate snapshot. It does not collect account credentials or create reservations.
- **PHP application** supports registration, sign-in, account-specific booking history, pending requests and optional Duffel flight offers. It does not charge customers or issue tickets.

## Run the PHP application

Use PHP 8.1 or newer with mysqli, mysqlnd and cURL, plus MariaDB 10.6 or newer. For local development, start MariaDB and create an empty database named `travel_booking_system` with UTF-8 support. Import these scripts in order into that database.

1. `schema.sql`
2. `flight_fields.sql`
3. `hotel_fields.sql`
4. `properties.sql`

Only use the initial schema on a fresh database. The separate `booking_fields.sql` migration is for older installations. The repository includes no customer accounts or booking history.

Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` in the server environment. Local defaults support XAMPP on 127.0.0.1. Run `php -S 127.0.0.1:8087` in the project directory and open [the local app](http://127.0.0.1:8087/).

For a server deployment the Dockerfile runs Apache and PHP. Supply a dedicated non-root database user, private database networking, persistent MariaDB storage and HTTPS at the hosting platform. Configure rate limits before accepting public registrations or enabling a paid flight provider. Never commit server credentials. See [flight setup](FLIGHTS.md).

## Rebuild the Pages demo

Use a separate MariaDB database with a name beginning with `safarly_preview_`. Import only the four setup scripts above. Set `DB_NAME` and the connection variables, then run `php preview/export.php`. Serve the generated `dist` directory as the root of the `gh-pages` branch. No PHP files or database credentials belong in that branch.

## Credits

[OurAirports](https://ourairports.com/data/) provides the airport directory. [Frankfurter](https://frankfurter.dev/) provides reference exchange rates. Destination and sample property photos come from Unsplash. See [city photos](assets/photos.txt) and [property photos](assets/stays.txt).

