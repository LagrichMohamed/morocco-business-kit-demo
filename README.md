# Morocco Business Kit demo

The demo site for [morocco-business-kit](https://github.com/LagrichMohamed/morocco-business-kit), a Laravel package for Moroccan businesses. Visitors can check an ICE or a RIB, calculate TVA, and tick what an invoice shows to see which required items are missing, in French, English or Arabic.

All example numbers are made up. "Well formed" does not mean that the company or account exists, and an invoice with nothing missing is not proven compliant. Nothing here is tax advice.

## Privacy

- ICE, RIB and TVA checks run in the visitor's browser. No number is sent to the server.
- The invoice tab is only a checklist. Visitors tick boxes, and never type or upload an invoice.
- There are no accounts, cookies or analytics. The chosen language is kept in the browser's local storage.
- Fonts are served by the site itself.

## Public MCP server

AI agents can use `/mcp`, which offers `check-ice` and `calculate-tva`. It does not offer a RIB tool, because a person's RIB is personal data, or an invoice tool, because invoices hold names and addresses. Each visitor is limited to 60 requests a minute, and the app does not store or log inputs.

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

These tests need Node.js too. One of them compares the ICE, RIB, TVA and words checks in the browser with the installed kit, so it fails when the kit changes and `resources/js` does not follow.

## Update the kit

1. `composer update lagrichmohamed/morocco-business-kit`
2. Run the tests: `composer test`
3. Commit `composer.lock`, then deploy: `bash deploy.sh`

The bank names, TVA rates and invoice items come from the kit, so a change there needs no change here. A new invoice condition also needs a choice on the invoice tab, and a test fails until it has one.

## Deploy

`deploy.sh` builds the committed code, uploads it to Hostinger and keeps the app outside `public_html`. Copy `.deploy.env.example` to `.deploy.env`, fill it in, then run:

```bash
bash deploy.sh
```

The server's `.env` is created on the first deploy and kept after that. Each deploy backs up `public_html` to `backups/` and keeps the last version of the app in `app-previous/`.
