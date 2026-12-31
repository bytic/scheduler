<?php

namespace Bytic\Scheduler\Loader\CacheLoader;

use Bytic\Scheduler\Events\EventCollection;
use Bytic\Scheduler\Loader\FileLoader\FileDetector;
use Bytic\Scheduler\Scheduler;
use DateInterval;
use Nip\Cache\Cacheable\HasCacheStore;
use Nip\Utility\Str;
use Nip\Utility\Traits\SingletonTrait;

/**
 * Class CacheLoader
 * @package Bytic\Scheduler\Loader\CacheLoader
 */
class CacheLoader
{
    use SingletonTrait;
    use HasCacheStore;

    /**
     * @param Scheduler $scheduler
     * @return bool
     */
    public static function loadEvents(Scheduler $scheduler)
    {
        $data = static::instance()->getDataFromCache();
        $events = is_array($data) ? ($data['events'] ?? null) : null;
        // A changed scheduler.php makes the cached events outdated
        if ($events instanceof EventCollection && $data['file'] === static::fileSignature($scheduler)) {
            $scheduler->setEvents($events);
            return true;
        }
        return false;
    }

    /**
     * @param Scheduler $scheduler
     */
    public static function saveEvents(Scheduler $scheduler)
    {
        static::instance()->saveDataToCache([
            'file' => static::fileSignature($scheduler),
            'events' => $scheduler->getEvents(),
        ]);
    }

    private static function fileSignature(Scheduler $scheduler): ?string
    {
        try {
            $file = (new FileDetector($scheduler))->getPath();
        } catch (\Exception $e) {
            return null;
        }

        return $file . '|' . md5_file($file);
    }

    /**
     * @param null $key
     * @return mixed|null
     * @throws \Psr\SimpleCache\InvalidArgumentException
     */
    protected function getDataFromCache($key = null)
    {
        return $this->cacheStore()->get($this->dataCacheKey($key));
    }

    /**
     * @param $data
     * @param null $key
     * @noinspection PhpDocMissingThrowsInspection
     */
    protected function saveDataToCache($data, $key = null)
    {
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->cacheStore()->set($this->dataCacheKey($key), $data, $this->dataCacheTtl($key));
    }

    /**
     * @param $key
     * @return string
     */
    protected function dataCacheKey($key = null): string
    {
        return Str::slug(__CLASS__) . $key;
    }

    /**
     * @param null $key
     * @return DateInterval
     */
    protected function dataCacheTtl($key = null)
    {
        return DateInterval::createFromDateString('1 year');
    }
}
