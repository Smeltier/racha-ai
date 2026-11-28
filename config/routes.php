<?php

use App\Controllers\UserController;
use App\Controllers\GroupController;
use App\Controllers\InviteController;
use App\Controllers\CategoryController;
use App\Controllers\ExpenseController;

return [
    ['GET', '/', UserController::class, 'showLogin'],
    ['GET', '/register', UserController::class, 'showRegister'],
    ['POST', '/register', UserController::class, 'register'],
    ['GET', '/login', UserController::class, 'showLogin'],
    ['POST', '/login', UserController::class, 'login'],
    ['POST', '/logout', UserController::class, 'logout'],
    ['GET', '/profile', UserController::class, 'showProfile'],
    ['POST', '/profile', UserController::class, 'updateProfile'],
    ['POST', '/profile/password', UserController::class, 'updatePassword'],
    ['POST', '/profile/delete', UserController::class, 'delete'],

    ['GET', '/groups', GroupController::class, 'showGroups'],
    ['GET', '/groups/create', GroupController::class, 'showCreate'],
    ['GET', '/groups/{id}/members', GroupController::class, 'showMembers'],
    ['GET', '/groups/{id}', GroupController::class, 'show'],
    ['GET', '/groups/{id}/edit', GroupController::class, 'showEdit'],
    ['POST', '/groups', GroupController::class, 'create'],
    ['POST', '/groups/{id}', GroupController::class, 'update'],
    ['POST', '/groups/{id}/delete', GroupController::class, 'delete'],
    ['POST', '/groups/{id}/leave', GroupController::class, 'leave'],
    ['POST', '/groups/{groupId}/members/{memberId}/remove', GroupController::class, 'removeMember'],
    ['POST', '/groups/{groupId}/members/{memberId}/promote', GroupController::class, 'promoteMember'],
    ['POST', '/groups/{groupId}/members/{memberId}/demote', GroupController::class, 'demoteMember'],

    ['GET', '/invites', InviteController::class, 'showInvites'],
    ['GET', '/groups/{groupId}/invites', InviteController::class, 'showGroupInvites'],
    ['POST', '/groups/{groupId}/invites', InviteController::class, 'invite'],
    ['POST', '/invites/{inviteId}/accept', InviteController::class, 'accept'],
    ['POST', '/invites/{inviteId}/decline', InviteController::class, 'decline'],
    ['POST', '/invites/{inviteId}/cancel', InviteController::class, 'cancel'],

    ['GET', '/groups/{groupId}/categories', CategoryController::class, 'showCategories'],
    ['POST', '/groups/{groupId}/categories', CategoryController::class, 'create'],
    ['POST', '/groups/{groupId}/categories/{categoryId}/delete', CategoryController::class, 'delete'],
    ['POST', '/groups/{groupId}/categories/{categoryId}/rename', CategoryController::class, 'rename'],
    ['POST', '/groups/{groupId}/categories/{categoryId}/recolor', CategoryController::class, 'recolor'],

    ['GET', '/groups/{groupId}/expenses', ExpenseController::class, 'showExpenses'],
    ['GET', '/groups/{groupId}/expenses/{expenseId}', ExpenseController::class, 'showDetails'],
    ['GET', '/groups/{groupId}/expenses/{expenseId}/edit', ExpenseController::class, 'showEdit'],
    ['POST', '/groups/{groupId}/expenses', ExpenseController::class, 'create'],
    ['POST', '/groups/{groupId}/expenses/{expenseId}', ExpenseController::class, 'update'],
    ['POST', '/groups/{groupId}/expenses/{expenseId}/delete', ExpenseController::class, 'delete'],
];
