<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const DEMO_PASSWORD = 'OsTicketDemo123!';

chdir('/var/www/html');

try {
    switch ($argv[1] ?? '') {
        case 'install':
            require 'setup/setup.inc.php';
            require INC_DIR . 'class.installer.php';

            $installer = new Installer('include/ost-config.php');
            if (!$installer->check_prereq()) {
                throw new RuntimeException('osTicket installation requirements are missing.');
            }
            if (!$installer->install([
                'name' => 'osTicket Development',
                'helpdesk_url' => getenv('OSTICKET_URL'),
                'email' => 'support@example.test',
                'lang_id' => 'en_US',
                'timezone' => 'UTC',
                'fname' => 'Demo',
                'lname' => 'Administrator',
                'admin_email' => 'demo-admin@example.test',
                'username' => 'demo-admin',
                'passwd' => DEMO_PASSWORD,
                'passwd2' => DEMO_PASSWORD,
                'prefix' => 'ost_',
                'dbhost' => getenv('OSTICKET_DB_HOST'),
                'dbname' => getenv('MYSQL_DATABASE'),
                'dbuser' => getenv('MYSQL_USER'),
                'dbpass' => getenv('MYSQL_PASSWORD'),
            ])) {
                throw new RuntimeException(implode("\n", $installer->getErrors()));
            }
            echo "Installed osTicket.\n";
            break;

        case 'seed':
            require 'main.inc.php';
            seedDemoAccounts($cfg);
            if (!unlink($argv[2])) {
                throw new RuntimeException('Unable to mark demo account setup as complete.');
            }
            echo "Demo accounts are ready.\n";
            break;

        default:
            throw new RuntimeException('Expected install or seed.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}

function seedDemoAccounts(OsticketConfig $cfg): void
{
    if (!Staff::lookup('demo-agent')) {
        [$roleId] = Role::objects()->order_by('id')->values_flat('id')->first();
        $agent = Staff::create([
            'username' => 'demo-agent',
            'firstname' => 'Demo',
            'lastname' => 'Agent',
            'email' => 'demo-agent@example.test',
            'dept_id' => $cfg->getDefaultDeptId(),
            'role_id' => $roleId,
            'isactive' => 1,
        ]);
        $agent->setPassword(DEMO_PASSWORD);
        if (!$agent->save()) {
            throw new RuntimeException('Unable to create the demo support agent.');
        }
    }

    $customer = User::fromVars([
        'name' => 'Demo Customer',
        'email' => 'demo-customer@example.test',
    ]);
    if (!$customer || !$customer->getId()) {
        throw new RuntimeException('Unable to create the demo customer.');
    }
    if (!$customer->getAccount()) {
        $account = UserAccount::createForUser($customer, [
            'backend' => 'client',
            'status' => UserAccountStatus::CONFIRMED,
            'timezone' => 'UTC',
        ]);
        $account->setPassword(DEMO_PASSWORD);
        if (!$account->save()) {
            throw new RuntimeException('Unable to save the demo customer account.');
        }
    }
}
