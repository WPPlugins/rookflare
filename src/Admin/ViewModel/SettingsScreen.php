<?php

declare(strict_types=1);

namespace Rookflare\Admin\ViewModel;

if (!defined('ABSPATH')) {
    exit;
}

final class SettingsScreen
{
    public function __construct(
        public readonly ?Notice $notice,
        public readonly ?Notice $endpointNotice,
        public readonly ConnectionForm $form,
        public readonly StatusCard $card,
    ) {
    }

    /**
     * @return list<Notice>
     */
    public function notices(): array
    {
        return array_values(array_filter([$this->notice, $this->endpointNotice]));
    }
}
