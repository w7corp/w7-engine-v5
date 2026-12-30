<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Plugin;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PluginCompose
{
    public function __construct(private PluginPackage $packages) {}

    /** @return list<array<string,mixed>> */
    public function fields(Plugin $plugin): array
    {
        $lang = $plugin->manifest['plugin']['defaultLang'] ?? 'zh';
        $result = [];
        foreach ($plugin->manifest['form'] ?? [] as $field) {
            $name = $field['name'];
            $type = $field['type'];
            $multiple = $type === 'checkbox' || ($type === 'select' && filter_var($field['multiple'] ?? false, FILTER_VALIDATE_BOOLEAN));
            $options = [];
            foreach (is_array($field['values'] ?? null) ? $field['values'] : [] as $option) {
                if (is_array($option) && is_scalar($option['value'] ?? null)) {
                    $options[] = ['label' => $this->packages->localized($option['label'] ?? (string) $option['value'], $lang), 'value' => $option['value']];
                }
            }
            $result[] = [
                'name' => $name, 'type' => $type, 'multiple' => $multiple, 'values' => $options,
                'required' => filter_var($field['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'label' => $this->packages->localized($field['label'] ?? $name, $lang),
                'description' => $this->packages->localized($field['description'] ?? '', $lang),
                'placeholder' => $this->packages->localized($field['placeholder'] ?? '', $lang),
                'span' => in_array($field['span'] ?? null, [12, 24], true) ? $field['span'] : 12,
                'default' => $type === 'password' ? '••••' : ($field['default'] ?? null),
                'value' => $type === 'password' ? null : ($plugin->config[$name] ?? $field['default'] ?? null),
                'saved' => $type === 'password' && filled($plugin->config[$name] ?? $field['default'] ?? null),
            ];
        }

        return $result;
    }

    /** @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function settings(Plugin $plugin, array $input): array
    {
        $values = [];
        foreach ($this->fields($plugin) as $i => $field) {
            $name = $field['name'];
            if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $name) || in_array($name, ['__proto__', 'constructor', 'prototype'], true)) {
                throw new BusinessException('无效的配置变量名称', 422);
            }
            $value = array_key_exists($name, $input) ? $input[$name] : $field['value'];
            if ($field['type'] === 'password' && blank($value)) {
                $value = $plugin->config[$name] ?? $plugin->manifest['form'][$i]['default'] ?? null;
            }
            $allowed = Rule::in(array_column($field['values'], 'value'));
            $rules = [$field['required'] ? 'required' : 'nullable'];
            $checks = [];
            if ($field['multiple']) {
                $rules[] = 'array';
                $rules[] = 'list';
                $rules[] = 'max:100';
                $checks['value.*'] = [$allowed];
            } else {
                $rules[] = match ($field['type']) {
                    'number' => 'numeric','switch' => 'boolean','radio','select' => $allowed,
                    'color' => 'regex:/^#[A-Fa-f0-9]{6}$/D','datetime' => 'date_format:Y-m-d H:i:s',
                    default => 'string',
                };
            }
            Validator::make(['value' => $value], ['value' => $rules] + $checks, [], ['value' => $field['label'], 'value.*' => $field['label']])->validate();
            $encoded = $this->text($value);
            if (strlen($encoded) > 16384 || str_contains($encoded, chr(0))) {
                throw new BusinessException('配置值过长或含非法字符', 422);
            }
            $values[$name] = $value;
        }
        if (array_diff_key($input, $values)) {
            throw new BusinessException('存在未声明的配置项', 422);
        }

        return $values;
    }

    private function text(mixed $value): string
    {
        return is_array($value) || is_bool($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : (string) $value;
    }

    /** @param array<string,mixed> $settings */
    public function document(Plugin $plugin, array $settings): string
    {
        $source = $this->packages->compose($plugin);
        $this->check(! array_diff(array_keys($source), ['services', 'volumes']) && count($source['services']) <= 12);
        $volumes = $source['volumes'] ?? [];
        $this->check(is_array($volumes));
        $output = [];
        foreach ($volumes as $name => $options) {
            $this->check(is_string($name) && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $name) && ($options === null || $options === []));
            $output['volumes'][$name] = new \stdClass;
        }
        foreach ($source['services'] as $name => $service) {
            $this->check(is_string($name) && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]*$/D', $name)
                && ! array_diff(array_keys($service), ['image', 'environment', 'restart', 'volumes', 'command']));
            $this->check(preg_match('~^[a-zA-Z0-9][a-zA-Z0-9./:@_-]{0,254}$~D', $service['image']) === 1);
            $item = ['image' => $service['image'], 'restart' => $service['restart'] ?? 'unless-stopped',
                'mem_limit' => '512m', 'cpus' => 1, 'pids_limit' => 256, 'security_opt' => ['no-new-privileges:true']];
            $this->check(in_array($item['restart'], ['always', 'no', 'unless-stopped', 'on-failure'], true));
            if (isset($service['command'])) {
                $cmd = $service['command'];
                $this->check(is_array($cmd) && array_is_list($cmd));
                foreach ($cmd as $arg) {
                    $this->check(is_string($arg) && ! str_contains($arg, '$'));
                }
                $item['command'] = $cmd;
            }
            $mounts = $service['volumes'] ?? [];
            $this->check(is_array($mounts) && array_is_list($mounts));
            foreach ($mounts as $mount) {
                $this->check(is_string($mount) && preg_match('~^([\w-]+):(/[a-zA-Z0-9_/-]+)$~D', $mount, $match)
                    && array_key_exists($match[1], $volumes));
                $item['volumes'][] = ['type' => 'volume', 'source' => $match[1], 'target' => $match[2]];
            }
            $env = $service['environment'] ?? [];
            $this->check(is_array($env));
            foreach ($env as $key => $expr) {
                $this->check(is_string($key) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $key) && is_scalar($expr));
                $value = $this->text($expr);
                if (str_contains($value, '$')) {
                    $this->check(preg_match('/^\$\{(\w+)(?::-([^$}{]*))?\}$/D', $value, $match) && array_key_exists($match[1], $settings));
                    $value = $this->text($settings[$match[1]]);
                    if ($value === '') {
                        $value = $match[2] ?? '';
                    }
                }
                $item['environment'][$key] = str_replace('$', '$$', $value);
            }
            $output['services'][$name] = $item;
        }

        $this->check(! isset($output['services']['prox-gateway']));
        if ($plugin->pages()) {
            $output['services']['prox-gateway'] = $this->gateway($plugin);
        }

        return json_encode($output, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /** @return array<string,mixed> */
    private function gateway(Plugin $plugin): array
    {
        $views = $plugin->manifest['view'];
        $this->check(count($views) <= 32);
        $conf = "server_names_hash_bucket_size 128; server { listen 8080 default_server; location = /healthz { return 200; } location / { return 404; } }\n";
        $depends = [];
        foreach ($views as $view) {
            $this->check(preg_match('~^tcp://([a-zA-Z][a-zA-Z0-9_-]*):([0-9]+)$~D', $view['entry'], $match) === 1);
            [, $service,$port] = $match;
            $depends[] = $service;
            $host = $plugin->viewHost($view['name']);
            $conf .= "server { listen 8080; server_name $host; location / { proxy_pass http://$service:$port; proxy_redirect off; } }\n";
        }
        // Only this managed service can publish a port. No submitted shell text.
        $init = 'echo '.base64_encode($conf).' | base64 -d > /etc/nginx/conf.d/default.conf && exec nginx -g "daemon off;"';

        return [
            'healthcheck' => ['test' => ['CMD', 'wget', '-q', '-O', '/dev/null', 'http://127.0.0.1:8080/healthz'], 'interval' => '3s', 'timeout' => '2s', 'retries' => 4],
            'image' => 'nginx:alpine', 'entrypoint' => ['/bin/sh', '-ec', $init],
            'ports' => [['host_ip' => '127.0.0.1', 'target' => 8080, 'protocol' => 'tcp']],
            'depends_on' => array_values(array_unique($depends)),
            'restart' => 'unless-stopped', 'mem_limit' => '128m', 'cpus' => 0.5, 'pids_limit' => 128,
            'security_opt' => ['no-new-privileges:true'],
        ];
    }

    /** @phpstan-assert true $valid */
    private function check(bool $valid): void
    {
        if (! $valid) {
            throw new BusinessException('Compose 配置不受支持。仅允许镜像、命令数组、声明的环境变量、重启策略及项目命名卷', 422);
        }
    }
}
