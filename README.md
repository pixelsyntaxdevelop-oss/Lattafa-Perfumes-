# Lattafa Concept — Pixel Syntax
Independent private proposal; not official Lattafa site. No actual orders, prices, payments or invented reviews. The preview uses original concept imagery and four sourced product records.
## Preview
Serve `preview/` with an HTTP static server, e.g. `python -m http.server 8000 --directory preview`. Browse `http://localhost:8000`. Cloudflare preview is separate from the WordPress build.
## WordPress foundation (not runtime-verified)
Copy .env.example to .env and set two unique strong passwords. Run `docker compose up -d db wordpress`; open http://localhost:8080 and finish installation. Then:
```sh
docker compose run --rm wpcli plugin install woocommerce --activate
docker compose run --rm wpcli plugin activate lattafa-concept-core
docker compose run --rm wpcli theme activate lattafa-concept
docker compose run --rm wpcli lattafa import --file=/data/products.json --dry-run
docker compose run --rm wpcli lattafa import --file=/data/products.json
```
All imported products remain drafts and have no prices. Never use this as a production store without implementing and testing the remaining brief. See PLAN.md and PROGRESS.md.
## Cloudflare Worker preview
`node cloudflare/build.mjs && node tests/worker.mjs` generates the bundled assets module and validates the Worker. Deploy the two modules together with a secret-text PREVIEW_PASSWORD binding (never commit the password), then enable the Worker subdomain. Username: preview. This is a protected prototype, not the WordPress runtime.

## Native WordPress preview
The separate WordPress.com private preview runs the custom theme, core plugin and WooCommerce. No real orders, prices or payments. The Cloudflare gateway supports redirecting authorised visitors to WordPress. Keep preview URL and password outside Git.
