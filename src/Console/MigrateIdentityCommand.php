<?php
/** ST Users by Group — Service TIC. SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
namespace GlpiPlugin\Stusersbygroup\Console;

use Glpi\Console\AbstractCommand;
use GlpiPlugin\Stusersbygroup\Compatibility;
use GlpiPlugin\Stusersbygroup\IdentityMigration;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use RuntimeException;

final class MigrateIdentityCommand extends AbstractCommand
{
    protected function configure(): void
    {
        $this->setName('plugins:stusersbygroup:migrate-identity')
            ->setDescription(__('Plan, apply or roll back the old plugin identity migration.', 'stusersbygroup'))
            ->addOption('plan-file', null, InputOption::VALUE_REQUIRED, __('Absolute path to the private migration plan file.', 'stusersbygroup'))
            ->addOption('dry-run', null, InputOption::VALUE_NONE, __('Simulate without database writes (default).', 'stusersbygroup'))
            ->addOption('apply', null, InputOption::VALUE_NONE, __('Apply a previously generated plan.', 'stusersbygroup'))
            ->addOption('rollback', null, InputOption::VALUE_NONE, __('Roll back the exact records in the applied plan.', 'stusersbygroup'))
            ->addOption('confirm-backup-and-offline', null, InputOption::VALUE_NONE, __('Confirm database backup and stopped web, API and background writers.', 'stusersbygroup'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            if (!Compatibility::isSupported()) { throw new RuntimeException(__('Unsupported GLPI environment.', 'stusersbygroup')); }
            $apply = $input->getOption('apply'); $rollback = $input->getOption('rollback');
            $path = $input->getOption('plan-file');
            if (($input->getOption('dry-run') && ($apply || $rollback)) || ($apply && $rollback) || (($apply || $rollback) && (!$input->getOption('confirm-backup-and-offline') || $path === null))) {
                throw new RuntimeException(__('Select one write mode, provide a plan file and confirm backup and offline operation.', 'stusersbygroup'));
            }
            if ($path !== null) { self::validatePath($path); }
            if (!$apply && !$rollback) {
                $plan = IdentityMigration::plan($this->getDb());
                $questions = $answers = $references = 0;
                foreach ($plan['rows'] as $row) {
                    if ($row['table'] === 'glpi_forms_questions') { ++$questions; }
                    else { ++$answers; $references += $row['references']; }
                }
                $output->writeln(sprintf(__('Dry run: %d questions, %d historical answer sets, %d historical type references. No database writes.', 'stusersbygroup'), $questions, $answers, $references), OutputInterface::OUTPUT_RAW);
                if ($path !== null) {
                    $json = json_encode($plan, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
                    $old = umask(0077);
                    try { $handle = @fopen($path, 'xb'); } finally { umask($old); }
                    if ($handle === false) { throw new RuntimeException(__('Unable to create a new private plan file.', 'stusersbygroup')); }
                    try {
                        if (fwrite($handle, $json) !== strlen($json) || !fflush($handle)) { throw new RuntimeException(__('Unable to create a new private plan file.', 'stusersbygroup')); }
                    } finally { fclose($handle); }
                    $output->writeln(__('Private migration plan saved.', 'stusersbygroup'), OutputInterface::OUTPUT_RAW);
                }
                return self::SUCCESS;
            }
            if (is_link($path) || !is_file($path) || (fileperms($path) & 0077) !== 0 || filesize($path) > 512 * 1024 * 1024) {
                throw new RuntimeException(__('Use a private, regular plan file with permissions 600.', 'stusersbygroup'));
            }
            $plan = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $count = IdentityMigration::execute($this->getDb(), $plan, (bool) $rollback);
            $output->writeln(sprintf(__('Committed %d changed rows. Clear the GLPI cache and verify the forms before reopening access.', 'stusersbygroup'), $count), OutputInterface::OUTPUT_RAW);
            return self::SUCCESS;
        } catch (\Throwable $e) {
            // Do not expose SQL or answer values in console errors.
            $message = get_class($e) === RuntimeException::class ? $e->getMessage() : __('Migration failed. Review server logs and keep maintenance mode enabled.', 'stusersbygroup');
            $output->writeln($message, OutputInterface::OUTPUT_RAW);
            return self::FAILURE;
        }
    }

    private static function validatePath(string $path): void
    {
        $parent = realpath(dirname($path));
        $root = realpath(GLPI_ROOT);
        if (!str_starts_with($path, '/') || $parent === false || $root === false || is_link($path)
            || $parent === $root || str_starts_with($parent . '/', $root . '/')
            || !is_dir($parent) || (fileperms($parent) & 0077) !== 0) {
            throw new RuntimeException(__('Use a private directory with permissions 700 outside the GLPI root.', 'stusersbygroup'));
        }
    }
}
