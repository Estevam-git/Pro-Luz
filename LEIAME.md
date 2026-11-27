# ProLuz — login com 3 perfis (PHP + MySQL / XAMPP)

1. Copie esta pasta (`proluz-site`) para `C:\xampp\htdocs\`
2. Abra o XAMPP Control Panel e inicie **Apache** e **MySQL**
3. Acesse http://localhost/phpmyadmin → aba **Importar** → escolha `banco/proluz.sql` → **Importar**
4. Acesse http://localhost/proluz-site/index.html e clique em **Login**

Usuários de teste (senha de todos: `Proluz@123`):
- admin@proluz.com      → painel do administrador
- professor@proluz.com  → painel do professor
- aluno@proluz.com      → painel do aluno

Configuração do banco: `config/db.php`.

## Ambientes (local x hospedagem)

O `config/db.php` detecta sozinho onde está rodando:

- **localhost (XAMPP)** → banco `proluz`, usuário `root`, senha vazia, URL base `/proluz-site`.
- **qualquer outro domínio (hospedagem)** → lê `config/db.producao.php`.

O `config/db.producao.php` **não vai para o GitHub** (está no `.gitignore`), porque contém a senha do banco.
Para publicar:

1. Copie `config/db.producao.exemplo.php` para `config/db.producao.php` e preencha com os dados do painel da hospedagem.
2. Envie **o conteúdo** desta pasta para `htdocs/` (o `index.html` deve ficar direto em `htdocs/index.html`), incluindo o `config/db.producao.php`.
3. Importe `banco/proluz.sql` no phpMyAdmin da hospedagem.

Obs.: o GitHub Pages só serve HTML estático — login, registro e painéis (PHP) funcionam apenas no XAMPP ou na hospedagem.
