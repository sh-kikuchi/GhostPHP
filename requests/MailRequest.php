<?php

namespace app\requests;

use ghostphp\aura\https\Request;
use ghostphp\aura\https\Validator;

/**
 * Class UploadRequest
 *
 * Handles file upload request data.
 */
class MailRequest extends Request {
    public string $mail;
    public string $username;
    public string $comment;

    /**
     * Validation rules.
     * @return mixed
     */
  protected function rules(Validator $validator): void{
    $_SESSION['ERROR_MESSAGES'] = [];
    // The recipient is the signed-in user's own address (see UserController::mail), so only the body is checked
    $validator->required($this->input('comment'), 'comment');
  }

}