# Tests

The tests run on a copy of the local database, `universalpos_test`. They refuse to run on any other database, and every test is rolled back.

Make or refresh the copy (from a Git Bash window):

    mysql -uroot -p -e "create database if not exists universalpos_test"
    mysqldump -uroot -p --single-transaction fenilivebakery_db | mysql -uroot -p universalpos_test

Run: `php vendor/bin/phpunit` (PHP 8.3).
