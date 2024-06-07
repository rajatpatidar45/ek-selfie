#!/bin/bash
set -e

echo "Deployment started ..."

# Enter maintenance mode or return true
# if already is in maintenance mode
(php artisan down) || true

# Pull the latest version of the app
git pull origin $BRANCH

# Clear the old cache
php artisan clear-compiled

# Recreate cache
php artisan optimize

# install npm dependencies
/root/.nvm/versions/node/v14.21.0/bin/npm install

# Compile npm assets
/root/.nvm/versions/node/v14.21.0/bin/npm run build

# Run database migrations
#php artisan migrate --force

# Exit maintenance mode
php artisan up

echo "Deployment finished!"
