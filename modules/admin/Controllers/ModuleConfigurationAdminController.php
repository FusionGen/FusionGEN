<?php

namespace Modules\Admin\Controllers;

use Closure;
use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\ModuleConfigurationManager;
use FusionGen\Modules\ModuleConfigurationStructuredValue;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Native CI4 administration for declarative module configuration values.
 *
 * @phpstan-type ConfigurationField array{
 *     name: string,
 *     type: string,
 *     label: string,
 *     help: string|null,
 *     value: bool|int|string|list<int>|array<string, string>,
 *     options: array<string, string>,
 *     min: int|null,
 *     max: int|null,
 *     keyMin: int|null,
 *     keyMax: int|null,
 *     requiredKeys: list<int>,
 *     allowedHosts: list<string>
 * }
 * @phpstan-type ModuleConfiguration array{
 *     slug: string,
 *     name: string,
 *     fields: list<ConfigurationField>
 * }
 */
final class ModuleConfigurationAdminController extends Controller
{
    private ModuleConfigurationManager $configuration;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void
    {
        parent::initController($request, $response, $logger);
        $this->configuration = service('moduleConfiguration');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function form(string $slug): string
    {
        return $this->renderForm($this->configuration($slug));
    }

    public function save(string $slug): ResponseInterface|string
    {
        $configuration = $this->configuration($slug);
        $input = [];
        $validationInput = [];
        foreach ($configuration['fields'] as $field) {
            if ($field['type'] === 'localized_string') {
                $translations = [];
                foreach ($this->locales() as $locale) {
                    $name = $field['name'] . '_' . $locale;
                    $value = $this->request->getPost($name);
                    $translations[$locale] = is_string($value) ? trim($value) : '';
                    $validationInput[$name] = $translations[$locale];
                }
                $input[$field['name']] = $translations;
                continue;
            }

            $value = $this->request->getPost($field['name']);
            $input[$field['name']] = is_string($value) ? trim($value) : '';
            $validationInput[$field['name']] = $input[$field['name']];
        }
        if (!$this->validateData($validationInput, $this->rules($configuration['fields']))) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $this->withValues($configuration, $input),
                $this->validator->getErrors(),
            ));
        }

        try {
            $this->configuration->save($slug, $input);
        } catch (RuntimeException $exception) {
            log_message(
                'error',
                'Module configuration save failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->response->setStatusCode(500)->setBody($this->renderForm(
                $this->withValues($configuration, $input),
                ['configuration' => $this->text('configurationSaveFailed')],
            ));
        }

        service('session')->setFlashdata('module_configuration_message', $this->text('configurationSaved'));

        return $this->response->redirect(site_url('admin/modules/' . $slug . '/config'));
    }

    /**
     * @param ModuleConfiguration $configuration
     * @param array<string, string> $errors
     */
    private function renderForm(array $configuration, array $errors = []): string
    {
        $heading = (string) lang('Admin.configurationHeading', [lang($configuration['name'])]);
        $fields = array_map(function (array $field): array {
            $field['label'] = (string) lang($field['label']);
            $field['help'] = $this->fieldHelp($field);
            $field['hasHelp'] = $field['help'] !== '';
            $field['isBoolean'] = $field['type'] === 'boolean';
            $field['isChoice'] = $field['type'] === 'choice';
            $field['isConsoleCommand'] = $field['type'] === 'console_command';
            $field['isCurrencyCode'] = $field['type'] === 'currency_code';
            $field['isDecimal'] = $field['type'] === 'decimal';
            $field['isInteger'] = $field['type'] === 'integer';
            $field['isIntegerList'] = $field['type'] === 'integer_list';
            $field['isIntegerMap'] = $field['type'] === 'integer_map';
            $field['isLocalizedString'] = $field['type'] === 'localized_string';
            $field['isNumericIdentifier'] = $field['type'] === 'numeric_identifier';
            $field['isTrustedHttpsUrl'] = $field['type'] === 'trusted_https_url';
            if ($field['isIntegerList'] && is_array($field['value'])) {
                $field['value'] = implode(', ', $field['value']);
            }
            if ($field['isChoice']) {
                $field['choices'] = [];
                foreach ($field['options'] as $value => $label) {
                    $field['choices'][] = [
                        'value' => $value,
                        'label' => $label,
                        'selected' => $value === $field['value'],
                    ];
                }
            }
            if ($field['isLocalizedString']) {
                $values = is_array($field['value']) ? $field['value'] : [];
                $field['translations'] = array_map(
                    static fn (string $locale): array => [
                        'locale' => $locale,
                        'label' => strtoupper($locale),
                        'value' => is_string($values[$locale] ?? null) ? $values[$locale] : '',
                    ],
                    $this->locales(),
                );
            }

            return $field;
        }, $configuration['fields']);
        $message = (string) service('session')->getFlashdata('module_configuration_message');

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'module_configuration_form.tpl',
            [
                'heading' => $heading,
                'fields' => $fields,
                'hasFields' => $fields !== [],
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'message' => $message,
                'hasMessage' => $message !== '',
                'action' => site_url(
                    'admin/modules/' . $configuration['slug'] . '/config',
                ),
                'backUrl' => site_url('admin/modules'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'locale' => $this->request->getLocale(),
            ],
            title: $heading,
            locale: $this->request->getLocale(),
        );
    }

    /**
     * @param list<ConfigurationField> $fields
     * @return array<string, string|array<int, string|Closure>>
     */
    private function rules(array $fields): array
    {
        $rules = [];
        foreach ($fields as $field) {
            if ($field['type'] === 'localized_string') {
                foreach ($this->locales() as $locale) {
                    $rules[$field['name'] . '_' . $locale] = $this->stringRule($field);
                }
                continue;
            }

            $rule = match ($field['type']) {
                'boolean' => 'required|in_list[0,1]',
                'integer' => 'required|integer',
                'integer_list' => ($field['allowEmptyList'] ? 'permit_empty' : 'required')
                    . '|max_length[1000]|regex_match[/^\s*[0-9]+(?:\s*,\s*[0-9]+)*\s*$/]',
                'choice' => 'required|in_list[' . implode(',', array_keys($field['options'])) . ']',
                'console_command' => 'required|max_length[60]'
                    . '|regex_match[/^\.[a-z]{2,}(?: [a-z]+)*$/D]',
                'currency_code' => 'required|regex_match[/^[A-Za-z]{3}$/D]',
                'decimal' => 'required|max_length[34]'
                    . '|regex_match[/^-?(?:0|[1-9][0-9]{0,19})(?:\.[0-9]{1,12})?$/D]',
                'integer_map' => [
                    'required',
                    'max_length[2000]',
                    $this->structuredRule($field),
                ],
                'numeric_identifier' => 'permit_empty|regex_match[/^[1-9][0-9]*$/D]'
                    . '|min_length[' . $field['min'] . ']'
                    . '|max_length[' . $field['max'] . ']',
                'trusted_https_url' => [
                    'permit_empty',
                    'max_length[' . $field['max'] . ']',
                    $this->structuredRule($field),
                ],
                'string' => $this->stringRule($field),
            };
            if ($field['type'] === 'integer' && $field['min'] !== null) {
                $rule .= '|greater_than_equal_to[' . $field['min'] . ']';
            }
            if ($field['type'] === 'integer' && $field['max'] !== null) {
                $rule .= '|less_than_equal_to[' . $field['max'] . ']';
            }
            $rules[$field['name']] = $rule;
        }

        return $rules;
    }

    /** @param ConfigurationField $field */
    private function stringRule(array $field): string
    {
        $rule = 'permit_empty';
        if ($field['min'] !== null && $field['min'] > 0) {
            $rule .= '|min_length[' . $field['min'] . ']';
        }
        if ($field['max'] !== null) {
            $rule .= '|max_length[' . $field['max'] . ']';
        }

        return $rule;
    }

    /** @param ConfigurationField $field */
    private function fieldHelp(array $field): string
    {
        $parts = [];
        if ($field['help'] !== null) {
            $parts[] = (string) lang($field['help']);
        }

        if ($field['type'] === 'boolean') {
            $parts[] = $this->text('configurationBooleanHelp');
        } elseif ($field['type'] === 'choice') {
            $parts[] = $this->text('configurationChoiceHelp');
        } elseif ($field['type'] === 'console_command') {
            $parts[] = $this->text('configurationConsoleCommandHelp');
        } elseif ($field['type'] === 'currency_code') {
            $parts[] = $this->text('configurationCurrencyCodeHelp');
        } elseif ($field['type'] === 'decimal') {
            $parts[] = $this->text('configurationDecimalHelp');
        } elseif ($field['type'] === 'integer') {
            $parts[] = $this->text('configurationIntegerHelp');
            $parts[] = $this->boundsHelp($field['min'], $field['max']);
        } elseif ($field['type'] === 'integer_list') {
            $parts[] = $this->text('configurationIntegerListHelp');
            $parts[] = $this->boundsHelp($field['min'], $field['max']);
        } elseif ($field['type'] === 'integer_map') {
            $parts[] = $this->text('configurationIntegerMapHelp');
            $parts[] = (string) lang('Admin.configurationIntegerMapRangeHelp', [
                $field['keyMin'],
                $field['keyMax'],
                $field['min'],
                $field['max'],
            ]);
            if ($field['requiredKeys'] !== []) {
                $parts[] = (string) lang('Admin.configurationIntegerMapRequiredHelp', [
                    implode(', ', $field['requiredKeys']),
                ]);
            }
        } elseif ($field['type'] === 'numeric_identifier') {
            $parts[] = $this->text('configurationNumericIdentifierHelp');
            $parts[] = (string) lang('Admin.configurationStringRangeHelp', [
                $field['min'],
                $field['max'],
            ]);
        } elseif ($field['type'] === 'trusted_https_url') {
            $parts[] = (string) lang('Admin.configurationTrustedHttpsUrlHelp', [
                implode(', ', $field['allowedHosts']),
            ]);
        } elseif ($field['min'] !== null && $field['min'] > 0) {
            $parts[] = (string) lang('Admin.configurationStringRangeHelp', [
                $field['min'],
                $field['max'],
            ]);
        } else {
            $parts[] = (string) lang('Admin.configurationStringLengthHelp', [
                $field['max'],
            ]);
        }

        return implode(' ', array_filter($parts));
    }

    /** @param ConfigurationField $field */
    private function structuredRule(array $field): Closure
    {
        return function (mixed $value, mixed $data, ?string &$error) use ($field): bool {
            try {
                if ($field['type'] === 'integer_map') {
                    ModuleConfigurationStructuredValue::integerMap(
                        $value,
                        $field['keyMin'],
                        $field['keyMax'],
                        $field['min'],
                        $field['max'],
                        $field['requiredKeys'],
                    );
                } else {
                    ModuleConfigurationStructuredValue::trustedHttpsUrl(
                        $value,
                        $field['allowedHosts'],
                        $field['max'],
                    );
                }
            } catch (RuntimeException) {
                $error = $this->text(
                    $field['type'] === 'integer_map'
                        ? 'configurationIntegerMapInvalid'
                        : 'configurationTrustedHttpsUrlInvalid',
                );

                return false;
            }

            return true;
        };
    }

    private function boundsHelp(?int $minimum, ?int $maximum): string
    {
        if ($minimum !== null && $maximum !== null) {
            return (string) lang('Admin.configurationIntegerRangeHelp', [$minimum, $maximum]);
        }
        if ($minimum !== null) {
            return (string) lang('Admin.configurationMinimumHelp', [$minimum]);
        }
        if ($maximum !== null) {
            return (string) lang('Admin.configurationMaximumHelp', [$maximum]);
        }

        return '';
    }

    /**
     * @param ModuleConfiguration $configuration
     * @param array<string, mixed> $values
     * @return ModuleConfiguration
     */
    private function withValues(array $configuration, array $values): array
    {
        foreach ($configuration['fields'] as &$field) {
            if (isset($values[$field['name']])) {
                $field['value'] = $values[$field['name']];
            }
        }
        unset($field);

        return $configuration;
    }

    /**
     * @return ModuleConfiguration
     */
    private function configuration(string $slug): array
    {
        try {
            return $this->configuration->configuration($slug);
        } catch (RuntimeException) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    /** @return list<string> */
    private function locales(): array
    {
        return array_values(array_filter(
            config(\Config\App::class)->supportedLocales,
            static fn (mixed $locale): bool => is_string($locale),
        ));
    }
}
