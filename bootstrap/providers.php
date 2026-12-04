<?php

use App\Modules\AI\AIServiceProvider;
use App\Modules\Automation\AutomationServiceProvider;
use App\Modules\CRM\CrmServiceProvider;
use App\Modules\Events\EventsServiceProvider;
use App\Modules\Finance\FinanceServiceProvider;
use App\Modules\Marketing\MarketingServiceProvider;
use App\Modules\Notifications\NotificationsServiceProvider;
use App\Modules\Pwa\PwaServiceProvider;
use App\Modules\Vendors\VendorsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    TenancyServiceProvider::class,
    CrmServiceProvider::class,
    EventsServiceProvider::class,
    VendorsServiceProvider::class,
    FinanceServiceProvider::class,
    MarketingServiceProvider::class,
    AutomationServiceProvider::class,
    AIServiceProvider::class,
    PwaServiceProvider::class,
    NotificationsServiceProvider::class,
];
