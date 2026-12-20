web: SAMUDERA_HEROKU_WEB=1 heroku-php-apache2 public/
fisho: php -r 'exit(function_exists("pcntl_alarm") ? 0 : 1);' && exec php artisan queue:work fisho --queue=fisho --sleep=2 --tries=1 --timeout=180 --memory=128
scheduler: php artisan schedule:work