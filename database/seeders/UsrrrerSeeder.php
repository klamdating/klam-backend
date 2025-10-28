<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('permissions')->truncate();

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $data = [
            $this->newPermission('Dashboard', 'dashboard', 'Dashboard'),
            $this->newPermission('All', 'user-list', 'User Manager'),
            $this->newPermission('Add', 'add', 'User Manager'),
            $this->newPermission('Edit', 'edit', 'User Manager'),
            $this->newPermission('Change status', 'status', 'User Manager'),
            //$this->newPermission('delete', 'User Manager'),

            $this->newPermission('All', 'sub-admin-list', 'Sub-Admin Manager'),
            $this->newPermission('Add', 'add', 'Sub-Admin Manager'),
            $this->newPermission('Edit', 'edit', 'Sub-Admin Manager'),
            $this->newPermission('Change status', 'status', 'Sub-Admin Manager'),

            $this->newPermission('Send notification', 'push-notification', 'Notification Manager'),
            $this->newPermission('All', 'list-notification', 'Notification Manager'),
            $this->newPermission('Delete', 'delete', 'Notification Manager'),

            //$this->newPermission('Country', 'country-list', 'Dropdown Manager'),
            $this->newPermission('All', 'country-list', 'Country'),
            $this->newPermission('Add', 'add', 'Country'),
            $this->newPermission('Edit', 'edit', 'Country'),
            $this->newPermission('Change status', 'status', 'Country'),
            $this->newPermission('Nationality', 'nationality-list', 'Dropdown Manager'),
            $this->newPermission('Body Types', 'body_types', 'Dropdown Manager'),
            $this->newPermission('Drinking', 'drinking', 'Dropdown Manager'),
            $this->newPermission('Lifestyle Choices', 'lifestyle_choices', 'Dropdown Manager'),
            $this->newPermission('Looking For', 'looking_for', 'Dropdown Manager'),
            $this->newPermission('Religions', 'religions', 'Dropdown Manager'),
            $this->newPermission('Workouts', 'workouts', 'Dropdown Manager'),
            $this->newPermission('Interest List', 'interestList', 'Dropdown Manager'),
            $this->newPermission('Standout Feature', 'standout-list', 'Dropdown Manager'),
            $this->newPermission('Partner', 'partner', 'Dropdown Manager'),
            $this->newPermission('Fantasy', 'fantasy', 'Dropdown Manager'),

            $this->newPermission('All', 'subscription-plans', 'Subscription Manager'),
            $this->newPermission('Add', 'add-subscription', 'Subscription Manager'),
            $this->newPermission('Edit', 'edit-subscription', 'Subscription Manager'),
            $this->newPermission('Change status', 'update-status', 'Subscription Manager'),

            $this->newPermission('All', 'gift-manager-list', 'Gift Manager'),
            $this->newPermission('Add', 'add', 'Gift Manager'),
            $this->newPermission('Edit', 'edit', 'Gift Manager'),
            $this->newPermission('Change status', 'status', 'Gift Manager'),

            $this->newPermission('All', 'coin-manager-list', 'Coin Manager'),
            $this->newPermission('Add', 'add', 'Coin Manager'),
            $this->newPermission('Edit', 'edit', 'Coin Manager'),
            $this->newPermission('Change status', 'status', 'Coin Manager'),

            $this->newPermission('All', 'coin-manager-list', 'Coin Manager'),
            $this->newPermission('Add', 'add', 'Coin Manager'),
            $this->newPermission('Edit', 'edit', 'Coin Manager'),
            $this->newPermission('Change status', 'status', 'Coin Manager'),
            
            $this->newPermission('All', 'report-manager-list', 'Report Manager'),

            $this->newPermission('All', 'email-manager', 'Email Templates'),
            $this->newPermission('Edit', 'edit-template', 'Email Templates'),

            $this->newPermission('All', 'cms-manager', 'Static Content'),
            $this->newPermission('Edit', 'edit-cms', 'Static Content'),

            $this->newPermission('Global Settings', 'settings', 'Global Settings'),

            $this->newPermission('Earning Manager', 'settings', 'Earning Manager'),

            $this->newPermission('Support Management', 'settings', 'Support Management'),


        ];

        DB::table('permissions')->insert($data);
    }

    public function newPermission($name, $action = '', $category = '')
    {
        return array(
            'name' => $name,
            'action' => $action,
            'group_name' => $category
        );
    }
}

