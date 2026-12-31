# scheduler

Scheduled tasks for ByTIC applications. They are listed in `scheduler.php`, in the root of the application:

```php
$scheduler->command('reports:send')
    ->daily()
    ->using('crontab');
```

The driver in `using()` says who runs the event: `crontab`, `database`, `internal` or `symfony`.

## Symfony Scheduler

Events with the driver `symfony` are run by a worker of Symfony Scheduler, not by the crontab.

```
composer require symfony/scheduler symfony/messenger dragonmantank/cron-expression
```

```php
$scheduler->command('reports:send')
    ->daily()
    ->using('symfony');
```

- **With FrameworkBundle:** turn on `framework.messenger` and `framework.scheduler`, and run
  `vendor/bin/bytic messenger:consume scheduler_bytic`. The events are the Symfony schedule `bytic`, which
  `debug:scheduler` shows too. This needs `bytic/application` 2.2.
- **Without it:** run `vendor/bin/bytic schedule:work`. It has the options `--time-limit` and `--limit`.

Things to know:

- Keep exactly one worker running, with systemd or Supervisor for example. Two workers run each event twice.
- The worker runs one event at a time, and waits until it ends.
- Events that are due while no worker runs are missed.
- Restart the worker after you change `scheduler.php`. The cached events are renewed then. Clear the cache after a change
  to another file that `scheduler.php` includes.
- An event for one moment (`runOnce()`) keeps using the driver `database`.
- Pausing, callbacks and pingers work as with the other drivers. An event that ends with an error is reported by the
  worker.

#### Inspiration
* https://github.com/schmittjoh/JMSJobQueueBundle
* https://github.com/j-guyon/CommandSchedulerBundle
* https://github.com/symfonycorp/croncape
* https://github.com/Indatus/dispatcher
* https://github.com/codestudiohq/laravel-totem
* https://github.com/helthe/Chronos
* https://github.com/lavary/crunz
* https://github.com/peppeocchi/php-cron-scheduler