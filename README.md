# Morocco Business Kit demo

The demo site for [morocco-business-kit](https://github.com/LagrichMohamed/morocco-business-kit), a Laravel package for Moroccan businesses. Visitors can check an ICE or a RIB, calculate TVA, withholding tax and stamp duty, and fill in an invoice that shows which required items are missing before they print it, in French, English or Arabic. The invoice itself is always in French.

All example numbers are made up. "Well formed" does not mean that the company or account exists, and an invoice with nothing missing is not proven compliant. Nothing here is tax advice.

## Privacy

- Every check and calculation runs in the visitor's browser. No number is sent to the server.
- The invoice is never sent or saved. It exists only in the open page, and closing the page erases it. Visitors keep it by printing it or saving it as a PDF, with the browser's own print window.
- The seller can add a logo to the invoice. The image stays in the browser too, and is never uploaded.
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

These tests need Node.js too. One of them compares every check and calculation in the browser with the installed kit: ICE, RIB, TVA, amounts in words, invoice totals, missing items, withholding tax and stamp duty. It fails when the kit changes and `resources/js` does not follow.

## Update the kit

1. `composer update lagrichmohamed/morocco-business-kit`
2. Run the tests: `composer test`
3. Commit `composer.lock`, then deploy: `bash deploy.sh`

The bank names, TVA rates, withholding cases, stamp duty rate and invoice items come from the kit, so a change there needs no change here. A new invoice item gets a plain text field at the end of the invoice. To give it a short name, add it to `lang/fr/invoice.php`. A new invoice condition needs a choice on the invoice tab, and a test fails until it has one.

## Deploy

`deploy.sh` builds the committed code, uploads it to Hostinger and keeps the app outside `public_html`. Copy `.deploy.env.example` to `.deploy.env`, fill it in, then run:

```bash
bash deploy.sh
```

The server's `.env` is created on the first deploy and kept after that. Each deploy backs up `public_html` to `backups/` and keeps the last version of the app in `app-previous/`.
