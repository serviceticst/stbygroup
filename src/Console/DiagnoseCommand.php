<?php

/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */

namespace GlpiPlugin\Stusersbygroup\Console;

use Glpi\Console\AbstractCommand;
use GlpiPlugin\Stusersbygroup\Diagnostics;
use GlpiPlugin\Stusersbygroup\Input;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class DiagnoseCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('plugins:stusersbygroup:diagnose')
            ->setAliases(['plugins:stusersbygroup:diagnostico'])
            ->setDescription(__('Check ST Users by Group and list dependent forms without changing records.', 'stusersbygroup'))
            ->addOption('json', null, InputOption::VALUE_NONE, __('JSON output for archiving.', 'stusersbygroup'))
            ->addOption('form-id', null, InputOption::VALUE_REQUIRED, __('Limit inspection to one form.', 'stusersbygroup'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $formId = $input->getOption('form-id');
        if ($formId !== null && Input::positiveId($formId) === null) {
            $output->writeln(__('Provide a positive integer ID in --form-id.', 'stusersbygroup'), OutputInterface::OUTPUT_RAW);
            return self::INVALID;
        }

        $report = Diagnostics::inspect($formId === null ? null : Input::positiveId($formId));
        if ($input->getOption('json')) {
            $output->writeln(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
        } else {
            $output->writeln(sprintf('%s %s | GLPI %s | PHP %s', $report['plugin'], $report['version'], $report['glpi'], $report['php']), OutputInterface::OUTPUT_RAW);
            $output->writeln(sprintf(__('Supported version: %s / Question registered: %s / Invalid configurations: %d', 'stusersbygroup'),
                $report['supported_version'] ? __('YES', 'stusersbygroup') : __('NO', 'stusersbygroup'),
                $report['question_registered'] ? __('YES', 'stusersbygroup') : __('NO', 'stusersbygroup'),
                $report['invalid_configurations']
            ), OutputInterface::OUTPUT_RAW);
            foreach ($report['missing_requirements'] as $requirement) {
                $output->writeln(__('Requirement: ', 'stusersbygroup') . self::singleLine($requirement), OutputInterface::OUTPUT_RAW);
            }
            $output->writeln(sprintf(__('%d questions in %d forms.', 'stusersbygroup'), $report['questions_count'], $report['forms_count']), OutputInterface::OUTPUT_RAW);
            foreach ($report['dependencies'] as $row) {
                $output->writeln(sprintf(
                    __('Form #%d (%s), question #%d (%s), group #%d: %s. Active=%d, deleted=%d.', 'stusersbygroup'),
                    $row['form_id'], self::singleLine((string) $row['form_name']),
                    $row['question_id'], self::singleLine((string) $row['question_name']),
                    $row['group_id'] ?? 0, $row['configuration_valid'] ? __('valid configuration', 'stusersbygroup') : __('REVIEW configuration', 'stusersbygroup'),
                    $row['is_active'], $row['is_deleted']
                ), OutputInterface::OUTPUT_RAW);
            }
            $output->writeln($report['notice'], OutputInterface::OUTPUT_RAW);
        }

        return $report['supported_version'] && $report['question_registered'] && $report['invalid_configurations'] === 0
            ? self::SUCCESS : self::FAILURE;
    }

    private static function singleLine(string $text): string
    {
        return preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text) ?? '';
    }
}
