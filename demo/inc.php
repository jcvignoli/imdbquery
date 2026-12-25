<?php

/**
 * Helper functions
 */
function esc($str)
{
    if ($str === null) {
        return '';
    }
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function renderValue($value)
{
    if ($value === null) {
        return '<em>null</em>';
    }
    if (is_bool($value)) {
        return $value ? 'true' : 'false';
    }
    if (is_scalar($value)) {
        $str = (string)$value;
        if (preg_match('~^https?://~i', $str)) {
            return '<a href="' . esc($str) . '" target="_blank">' . esc($str) . '</a>';
        }
        return esc($str);
    }
    if (is_array($value)) {
        if (empty($value)) {
            return '<em>(empty array)</em>';
        }
        // Check if sequential or associative
        $isSeq = array_keys($value) === range(0, count($value) - 1);
        if ($isSeq) {
            $items = [];
            foreach ($value as $item) {
                $items[] = '<li>' . renderValue($item) . '</li>';
            }
            return '<ul class="demo-list">' . implode('', $items) . '</ul>';
        } else {
            $rows = [];
            foreach ($value as $k => $v) {
                $rows[] = '<tr><th>' . esc($k) . '</th><td>' . renderValue($v) . '</td></tr>';
            }
            return '<table class="demo-subtable">' . implode('', $rows) . '</table>';
        }
    }
    if (is_object($value)) {
        if (method_exists($value, '__toString')) {
            return esc((string)$value);
        }
        return esc(get_class($value));
    }
    return esc((string)$value);
}

function getDemoConfigFile(): string
{
    return __DIR__ . '/config-temp.json';
}

function getDemoConfigData(): array
{
    $file = getDemoConfigFile();
    if (file_exists($file)) {
        $content = file_get_contents($file);
        if ($content !== false) {
            $data = json_decode($content, true);
            if (is_array($data)) {
                return $data;
            }
        }
    }
    return [];
}

function getDemoConfig(): \Imdb\Config
{
    $config = new \Imdb\Config();
    $data = getDemoConfigData();

    if (isset($data['cacheUse'])) {
        $config->cacheUse = (bool)$data['cacheUse'];
    }
    if (isset($data['cacheStore'])) {
        $config->cacheStore = (bool)$data['cacheStore'];
    }
    if (isset($data['useLocalization'])) {
        $config->useLocalization = (bool)$data['useLocalization'];
    }
    if (!empty($data['language'])) {
        $config->language = (string)$data['language'];
    }
    if (!empty($data['apiUrl'])) {
        $config->apiUrl = (string)$data['apiUrl'];
    }

    return $config;
}

function getDemoLogger(): ?\Monolog\Logger
{
    $data = getDemoConfigData();
    if (isset($data['logger'])) {
        $val = (string)$data['logger'];
        if ($val === 'new \Monolog\Logger()' || $val === 'logger' || $val === 'true' || $val === '1') {
            require_once __DIR__ . '/ColorLineFormatter.php';
            $log = new \Monolog\Logger('demoImdbQuery');
            $handler = new \Monolog\Handler\StreamHandler('php://output', \Monolog\Level::Debug);
            $handler->setFormatter(new \Imdb\Demo\ColorLineFormatter("[IMDbQuery] <b>%level_name%</b> %message% %context% [%datetime%]", null, true, true));
            $log->pushHandler($handler);
            return $log;
        }
    }
    return null;
}
