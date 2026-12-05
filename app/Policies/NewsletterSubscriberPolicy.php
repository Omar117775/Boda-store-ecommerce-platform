<?php

namespace App\Policies;

class NewsletterSubscriberPolicy extends PermissionPolicy
{
    protected string $resource = 'content';
}
