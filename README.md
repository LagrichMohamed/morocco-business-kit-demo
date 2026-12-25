# Morocco Business Kit demo

The demo site for [morocco-business-kit](https://github.com/LagrichMohamed/morocco-business-kit), a Laravel package for Moroccan businesses. Visitors can check an ICE or a RIB and calculate TVA, in French, English or Arabic.

All example numbers are made up. "Well formed" does not mean that the company or account exists, and nothing here is tax advice.

## Privacy

- ICE, RIB and TVA checks run in the visitor's browser. No number is sent to the server.
- There are no accounts, cookies or analytics. The chosen language is kept in the browser's local storage.
- Fonts are served by the site itself.

## Public MCP server

AI agents can use `/mcp`, which offers `check-ice` and `calculate-tva`. It does not offer a RIB tool, because a person's RIB is personal data. Each visitor is limited to 60 requests a minute, and the app does not store or log inputs.

The page shows the address only when `APP_ENV` is `production`.

## Run it locally

You need PHP 8.3 or later, Composer and Node.js.

```bash
composer run setup
php artisan serve
```

Run `npm run dev` in a second terminal while you change the design.

## Tests

```bash
composer test
```
