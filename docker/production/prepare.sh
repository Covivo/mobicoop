#!/bin/sh
# Completes the image at build time: default configuration, public assets of the bundles, folders to write in.
set -eu
cd /app
api=mobicoop-platform/api

for file in $(find config "$api/config" -name '*.json.dist'); do
  [ -f "${file%.dist}" ] || cp "$file" "${file%.dist}"
done
for file in domains sso; do
  [ -f "$api/config/user/$file.json" ] || echo '{}' > "$api/config/user/$file.json"
done

[ ! -d translations/email ] || ln -sfn ../../translations/email "$api/translations_client"
[ ! -d templates/bundles/MobicoopBundle/email ] || ln -sfn ../../../templates/bundles/MobicoopBundle/email "$api/templates/email_client"
[ ! -d templates/bundles/MobicoopBundle/communicationAlt ] || ln -sfn ../../../templates/bundles/MobicoopBundle/communicationAlt "$api/templates/communicationAlt_client"

export APP_ENV=prod APP_DEBUG=0
php bin/console assets:install public --no-interaction
php "$api/bin/console" assets:install "$api/public" --no-interaction

rm -rf var "$api/var" .git mobicoop-platform/.git
echo ok > healthz
mkdir -p var "$api/var" "$api/public/upload" "$api/export"
cp -a "$api/public/upload" /opt/upload-defaults
chown -R www-data:www-data var "$api/var" "$api/public/upload" "$api/export"
