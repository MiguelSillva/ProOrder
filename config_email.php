<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Envia o e-mail de recuperação de senha com o estilo visual Pro Order.
 * Funcionalidade SMTP e lógica de Token mantidas integralmente.
 */
function sendRecoveryEmail($email, $token) {
    $mail = new PHPMailer(true);
    try {
        // Configurações do Servidor SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'proordernoreplyemail@gmail.com'; 
        $mail->Password   = 'bqkaxxlqttkiywxy';    
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';


        // Destinatários
        $mail->setFrom('proordernoreplyemail@gmail.com', 'Pro Order - Suporte');
        $mail->addAddress($email);

        // Conteúdo do E-mail (HTML)
        $mail->isHTML(true);
        $mail->Subject = 'Recuperação de Senha - Pro Order';
        
        $baseUrl = 'http://localhost/PROORDER/'; 
        $fullLink = $baseUrl . 'reset_password.php?token=' . $token;
        
        // Estilização do corpo do e-mail com a nova paleta Pro Order
        $mail->Body = "
            <div style='background-color: #f8fafc; padding: 40px; font-family: sans-serif; color: #1e293b;'>
                <div style='max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid #e2e8f0;'>
                    
                    <div style='background-color: #0f172a; padding: 30px; text-align: center;'>
                        <h1 style='color: #ffffff; margin: 0; font-size: 24px;'>Pro Order</h1>
                        <p style='color: #60a5fa; margin: 5px 0 0 0; font-size: 12px; text-transform: uppercase; letter-spacing: 2px;'>Management System</p>
                    </div>

                    <div style='padding: 40px;'>
                        <h2 style='color: #0f172a; margin-top: 0;'>Recuperação de Senha</h2>
                        <p style='font-size: 16px; line-height: 1.6;'>Olá,</p>
                        <p style='font-size: 16px; line-height: 1.6;'>Recebemos uma solicitação para redefinir a senha da sua conta no sistema <strong>Pro Order</strong>.</p>
                        <p style='font-size: 16px; line-height: 1.6;'>Se foi você quem solicitou, clique no botão abaixo para criar sua nova credencial:</p>
                        
                        <div style='text-align: center; margin: 35px 0;'>
                            <a href='{$fullLink}' style='background-color: #2563eb; color: #ffffff; padding: 14px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; display: inline-block; box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);'>Redefinir Minha Senha</a>
                        </div>

                        <p style='font-size: 14px; color: #64748b; background-color: #f1f5f9; padding: 15px; border-radius: 6px; text-align: center;'>
                            <strong>Atenção:</strong> Por motivos de segurança, este link expirará em <strong>5 minutos</strong>.
                        </p>
                    </div>

                    <div style='padding: 20px; text-align: center; background-color: #f8fafc; border-top: 1px solid #e2e8f0;'>
                        <p style='font-size: 12px; color: #94a3b8; margin: 0;'>Se você não solicitou esta alteração, ignore este e-mail por segurança.</p>
                        <p style='font-size: 12px; color: #94a3b8; margin: 5px 0 0 0;'>&copy; " . date('Y') . " Pro Order Management System.</p>
                    </div>
                </div>
            </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erro no envio de email: {$mail->ErrorInfo}");
        return false;
    }
}