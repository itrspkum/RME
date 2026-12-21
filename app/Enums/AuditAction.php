<?php

namespace App\Enums;

enum AuditAction: string
{
    case LOGIN = 'login';
    case LOGOUT = 'logout';
    case LOGIN_FAILED = 'login_failed';
    case SESSION_TIMEOUT = 'session_timeout';
    case CREATE = 'create';
    case UPDATE = 'update';
    case DELETE = 'delete';
    case VIEW = 'view';
    case TOGGLE_STATUS = 'toggle_status';
    case RESET_PASSWORD = 'reset_password';
    case PERMISSION_SYNC = 'permission_sync';
}
