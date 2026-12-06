<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class EmailLog
 * 
 * @property int $id
 * @property string $to_email
 * @property string|null $subject
 * @property string $status
 * @property string|null $error_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @package App\Models
 */
class EmailLog extends Model
{
	protected $table = 'email_logs';

	protected $fillable = [
		'to_email',
		'subject',
		'status',
		'error_message'
	];
}
