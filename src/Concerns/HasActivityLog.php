<?php

namespace MenaEhab\InertiaToolkit\Concerns;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

trait HasActivityLog
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $key = Str::snake(class_basename($this));
        $prefix = config('inertia-toolkit.translation_prefix', 'keywords');

        $logName = property_exists($this, 'logName') && ! empty($this->logName) ? $this->logName : $key;

        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName($logName)
            ->setDescriptionForEvent(function (string $eventName) use ($key, $prefix) {
                $modelLabel = __("{$prefix}.{$key}");
                if ($modelLabel === "{$prefix}.{$key}") {
                    $modelLabel = Str::headline(class_basename($this));
                }

                $eventKey = "{$prefix}.model_has_been_{$eventName}";
                if (Lang::has($eventKey)) {
                    return __($eventKey, ['model' => $modelLabel]);
                }

                return "{$modelLabel} {$eventName}";
            });
    }
}
