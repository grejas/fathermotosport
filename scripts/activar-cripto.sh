#!/bin/bash
# Enciende cripto/USDC en el checkout (Stripe ya aprobó crypto_payments). Bizum sigue apagado.
set -u
APP="/home/u206357267/domains/fathermotosport.com/api"
PHP="/opt/alt/php82/usr/bin/php"
cd "$APP" || exit 1
cp .env .env.bak-cripto
if grep -q '^STRIPE_CRYPTO_ENABLED=' .env; then
  sed -i 's/^STRIPE_CRYPTO_ENABLED=.*/STRIPE_CRYPTO_ENABLED=true/' .env
else
  printf '\nSTRIPE_CRYPTO_ENABLED=true\n' >> .env
fi
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache >/dev/null
$PHP artisan route:cache >/dev/null
echo "Config: $(curl -s https://api.fathermotosport.com/api/v1/payments/stripe/config)"
echo "OK activar cripto"
