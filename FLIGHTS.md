# Safarly flight search

Open http://127.0.0.1:8087/ while the local PHP server and XAMPP MySQL are running. To restart PHP from this directory, run `C:\xampp\php\php.exe -S 127.0.0.1:8087`. This project uses the Desktop copy. On a separate MariaDB installation, apply booking_fields.sql then flight_fields.sql to the original travel_booking_system database.

## Connect a provider

1. Get an access token from https://dashboard.duffel.com/ for an authorized account. Test tokens produce simulated offers. Live searches require live access and may incur provider charges.
2. Double-click **Connect flights.cmd** in the project folder. Enter the token at the hidden prompt. It is stored as a plain text file in your Windows profile at %USERPROFILE%\.safarly\duffel.token, outside the site. Keep it private. Remove this file to disconnect. A server environment variable named DUFFEL_ACCESS_TOKEN takes precedence.
3. Search again from the Flights tab. Use airport suggestions or codes like KHI and DXB. Each search is for one adult in economy. Dates and times use the local time at each airport. Expiry is displayed in Pakistan time.

## Scope

Flight searches use [Duffel offer requests](https://duffel.com/docs/api/offer-requests/create-offer-request). The app displays up to 20 offers, sorted by currency and price. KAYAK, Google Flights, Skyscanner, Expedia and Aviasales links include airports and dates. Aviasales infers the year. Verify the selected dates on each site. Wego and Sastaticket open for manual search. No baggage weight, account information or access tokens are sent in the links. Baggage kg is the total checked weight requested. Confirm actual allowance and fees separately. Requests are saved as Pending in My bookings. They do not place airline orders, charge cards, reserve seats or issue tickets.

Airport directory from [OurAirports](https://ourairports.com/data/) filtered to scheduled passenger airports with IATA codes. Some city display names are adjusted for search. Flight search needs internet access for provider results. The directory and local requests work offline.

Keep this development server on localhost. Before public deployment configure dedicated database credentials, HTTPS, production error handling, request limits and provider spending controls.