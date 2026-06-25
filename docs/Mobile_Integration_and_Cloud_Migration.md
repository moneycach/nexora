## Nexora Mobile – Integração com Backend Web e Migração para Nuvem

### 1. Arquitetura Geral
- **Backend Web**: Aplicação Laravel (PHP) localizada atualmente em `http://192.168.2.14:8000/`.
- **App Mobile**: Aplicativo Android nativo (Kotlin + Jetpack Compose) em `mobile_app/`, com:
  - Módulos locais (login, dashboard, POS, sincronização).
  - Integração por API REST com o backend (`NexoraApiService`).
  - Mecanismo de sincronização offline via Room + fila de sync (`SyncRepository` / `SyncWorker`).
  - Tela de registro e demais telas web abertas via `WebViewScreen`, garantindo fidelidade visual com a versão web.

### 2. Pontos de Integração entre Mobile e Web
- **Base URL (todas as APIs e WebView)**  
  - Definida em `Constants.BASE_URL` (`mobile_app/app/src/main/java/com/nexora/mobile/util/Constants.kt`):
    - Atual: `http://192.168.2.14:8000/`
  - Usada por:
    - `Retrofit` (REST): `NexoraApiService`
    - WebView de registro: `WebViewScreen(url = Constants.BASE_URL + "business/register")`
    - Qualquer futura navegação web dentro do app.

- **Autenticação / Login**
  - Interface REST: `NexoraApiService.login()` (`api/mobile/login`).
  - Implementação de repositório: `AuthRepository.login()`.
  - Fluxo:
    1. Tela `LoginScreen` → chama `LoginViewModel.login(username, password)`.
    2. `LoginViewModel` delega para `AuthRepository.login()`.
    3. `AuthRepository` faz `POST api/mobile/login` com `LoginRequest`.
    4. Backend web devolve `LoginResponse` (token + dados do usuário).
    5. Token e dados são persistidos em `PreferenceManager` para uso nas próximas chamadas.
    6. Em caso de sucesso, é agendada sincronização (`SyncRepository.scheduleSync()`).
  - Header de autenticação:
    - Configurado em `AppModule.provideOkHttpClient()` via interceptor:
      - `Authorization: Bearer <token>` em todas as requisições após login.

- **Registro (“Registre-se agora”)**
  - Na tela de login, o badge “Ainda não é registrado? Registre-se agora” chama `onNavigateToRegister()`.
  - `MainActivity.NexoraAppNavigation()` mapeia `"register_web"` para:
    - `WebViewScreen(url = Constants.BASE_URL + "business/register")`.
  - A tela de registro carregada é exatamente a mesma da web, mantendo:
    - Páginas/telas, layout, elementos de design, animações e UX idênticas.

- **Sincronização de Dados**
  - **Pull Sync (servidor → mobile)**:
    - Rota: `POST api/mobile/sync/pull`.
    - Serviço: `NexoraApiService.pullSync()`.
    - Repositório: `SyncRepository.performPullSync()`.
    - Dados gravados via DAOs em `AppDatabase` (`SyncDataDao`, etc.).
    - Marca timestamp em `PreferenceManager.setLastSyncedAt()`.
  - **Push Sync (mobile → servidor)**:
    - Rota: `POST api/mobile/sync/push`.
    - Serviço: `NexoraApiService.pushSync()`.
    - Repositório: `SyncRepository.performPushSync()`.
    - Fila de sincronização: tabela local `SyncEntity` controlada por `SyncDao`.
    - Vendas e outras modificações são enfileiradas com `SyncRepository.addToQueue()`.

- **Vendas / POS**
  - `PosViewModel.checkout()`:
    - Cria `TransactionEntity` + `SellLineEntity` e grava via `TransactionDao`.
    - Monta `PushSalePayload` e o serializa com `Gson`.
    - Enfileira para sync via `SyncRepository.addToQueue("mobile/sync/push", "POST", payload, ...)`.
  - No backend, a rota `api/mobile/sync/push` processa essas vendas de forma idêntica à web.

### 3. Configurações de Servidor e Variáveis de Ambiente

#### 3.1. Backend Laravel (Web)
- **Variáveis típicas no `.env`** (alto nível, podem variar conforme seu ambiente atual):
  - **DB**:
    - `DB_CONNECTION=mysql`
    - `DB_HOST=SEU_HOST_DB`
    - `DB_PORT=3306`
    - `DB_DATABASE=nexora`
    - `DB_USERNAME=nexora_user`
    - `DB_PASSWORD=********`
  - **APP / URL**:
    - `APP_URL=http://192.168.2.14:8000`
  - **Cache / Queue**:
    - `CACHE_DRIVER=redis`
    - `QUEUE_CONNECTION=redis` (ou `database`)
  - **Mail / Notificações**:
    - `MAIL_MAILER=smtp`
    - `MAIL_HOST=smtp.seuprovedor.com`
  - **Pusher / Realtime** (ver `config/broadcasting.php` e `config/services.php`):
    - `PUSHER_APP_ID=...`
    - `PUSHER_APP_KEY=...`
    - `PUSHER_APP_SECRET=...`
    - `PUSHER_APP_CLUSTER=mt1`

- **Rotas que devem estar ativas para o mobile**:
  - `api/mobile/login`
  - `api/mobile/dashboard`
  - `api/mobile/sync/pull`
  - `api/mobile/sync/push`
  - `api/mobile/sync/redeem`
  - Rotas web:
    - `/business/register`
    - Demais rotas necessárias para o fluxo normal da aplicação web.

#### 3.2. App Android (Mobile)
- **Arquivo `Constants.kt`**:
  - `const val BASE_URL = "http://192.168.2.14:8000/"`
  - Para ambiente de produção em nuvem, você mudará apenas esta constante para o domínio HTTPS público.

- **Hilt & Retrofit (`AppModule.kt`)**:
  - `provideOkHttpClient`:
    - Interceptor de log: `HttpLoggingInterceptor` (nível `BODY`) – mantenha em debug, reduza em produção se quiser.
    - Interceptor de autenticação:
      - Lê token de `PreferenceManager.getToken()`.
      - Adiciona header `Authorization: Bearer <token>`.
    - `certificatePinner`:
      - Configurado para hostname `"nexora.com"` com pin SHA-256 placeholder.
      - Em produção, troque:
        - Hostname para o domínio real (`api.seudominio.com`, por exemplo).
        - Fingerprint SHA-256 para o pin real do certificado TLS.
  - `provideRetrofit`:
    - Usa `Constants.BASE_URL`.
    - Usa `GsonConverterFactory.create(gson)` (lenient).

- **Chaves de API / Integrações Externas**
  - **Pusher**:
    - `Constants.PUSHER_APP_KEY`
    - `Constants.PUSHER_CLUSTER`
  - **Firebase**:
    - Configuração via `google-services.json` (não está detalhado aqui, mas o projeto já depende de `firebase-analytics` e `firebase-messaging`).
  - **Segurança**:
    - Criptografia local via `androidx.security:security-crypto`.
    - Biometria via `androidx.biometric:biometric`.

### 4. Tratamento de Exceções e Erro de `java.lang.Class cannot be cast to java.lang.reflect.ParameterizedType`
- O erro típico `java.lang.Class cannot be cast to java.lang.reflect.ParameterizedType` costuma ocorrer em:
  - Adaptações de `CallAdapter`/`Converter` de Retrofit.
  - Uso incorreto de tipos genéricos em bibliotecas de reflexão.
- Neste projeto:
  - Não há uso customizado de `CallAdapter.Factory` ou `Converter.Factory` além do `GsonConverterFactory`.
  - O tratamento foi endurecido em `AuthRepository.login()`:
    - `catch (e: ClassCastException)` devolve mensagem amigável:  
      “Falha interna ao processar a resposta do servidor. Tente novamente ou contate o suporte.”
  - `AuthRepository` e `SyncRepository` também encapsulam exceções gerais em `Resource.Error`, evitando crash na UI.

### 5. Verificação Obrigatória de Conectividade de Rede

- **Componente de rede (`NetworkMonitor`)**
  - Local: `mobile_app/app/src/main/java/com/nexora/mobile/util/NetworkMonitor.kt`.
  - Fornece:
    - `val isOnline: Flow<Boolean>` – monitoramento reativo de conectividade.
    - `fun isCurrentlyOnline(): Boolean` – verificação síncrona para pontos críticos.
  - Injetado via Hilt:
    - `AppModule.provideNetworkMonitor(@ApplicationContext context)`.

- **Pontos em que a conectividade é obrigatória**:
  - **Login / Autenticação**
    - Em `AuthRepository.login()` e `AuthRepository.redeemToken()`:
      - Antes de qualquer chamada a API:
        - Se `!networkMonitor.isCurrentlyOnline()`:
          - Retorna `Resource.Error("Sem conexão com a internet. Verifique sua rede e tente novamente.")`.
          - A UI exibe o erro (toast na `LoginScreen`), impedindo login offline.
  - **Vendas / Modificações de Dados (POS)**
    - Em `PosViewModel.checkout()`:
      - Antes de gravar/confirmar venda:
        - Se `!networkMonitor.isCurrentlyOnline()`:
          - Define `_errorMessage` com `"Não é possível finalizar a venda sem conexão com a internet."`.
          - Interrompe o fluxo de checkout.
      - Resultado:
        - Nenhuma operação de venda é finalizada ou enfileirada para sync sem rede.
  - **WorkManager (Sync em Segundo Plano)**
    - `SyncRepository.scheduleSync()` define `Constraints` com:
      - `setRequiredNetworkType(NetworkType.CONNECTED)`.
    - Garantia: Jobs de sincronização só rodam quando há rede ativa.

### 6. Geração de APK – Configurações e Procedimento

#### 6.1. Assinatura (Signing)
- Arquivos relevantes:
  - `mobile_app/keystore.properties`
  - `mobile_app/release-key.jks` (ou outro keystore definido em `storeFile`).
  - `mobile_app/app/build.gradle.kts` (`signingConfigs` e `buildTypes.release`).
- Exemplo de `keystore.properties` (já existente):
```properties
storeFile=release-keystore.jks
storePassword=password
keyAlias=nexora
keyPassword=password
```
- Em `build.gradle.kts` do módulo `app`:
  - `signingConfigs.create("release")` lê `keystore.properties` e aplica na build de release.

#### 6.2. Comandos de Build
- Pré-requisitos:
  - Java JDK 17 instalado.
  - Variável de ambiente `JAVA_HOME` apontando para o diretório do JDK.
  - `java` disponível no `PATH`.
- Build em ambiente Windows (PowerShell):
```powershell
cd mobile_app
.\gradlew.bat assembleRelease
```
- Build em Linux/Mac:
```bash
cd mobile_app
./gradlew assembleRelease
```
- Saída esperada:
  - APK em `mobile_app/app/build/outputs/apk/release/app-release.apk`.

### 7. Migração para Servidor em Nuvem

#### 7.1. Passos de Migração – Backend
1. **Provisionar infraestrutura na nuvem**:
   - Escolher provedor (AWS, GCP, Azure, etc.).
   - Criar instância (ou serviço gerenciado) para rodar PHP/Laravel + servidor web (Nginx/Apache).
   - Criar banco de dados gerenciado (MySQL/PostgreSQL) compatível com a configuração atual.
2. **Copiar código e dependências**:
   - Clonar o repositório da aplicação Laravel.
   - Rodar `composer install --no-dev` no ambiente de produção.
   - Configurar permissões para `storage/` e `bootstrap/cache/`.
3. **Configurar `.env` de produção**:
   - Ajustar:
     - `APP_ENV=production`
     - `APP_DEBUG=false`
     - `APP_URL=https://api.seudominio.com` (ou o domínio público desejado).
     - Variáveis de DB apontando para o banco na nuvem.
     - Variáveis de cache/queue (Redis ou similar).
     - Chaves de Pusher, mailer, e qualquer integração de terceiros.
4. **Migrar Banco de Dados**:
   - Gerar backup do banco on-premise (`mysqldump` ou equivalente).
   - Restaurar no banco na nuvem.
   - Rodar `php artisan migrate --force` para alinhar estrutura (se necessário).
5. **Configurar SSL/TLS**:
   - Emitir certificado (Let’s Encrypt ou outro).
   - Configurar HTTPS no Nginx/Apache.
   - Garantir que o endpoint público usado pelo mobile seja sempre HTTPS.

#### 7.2. Ajustes Necessários no App Mobile para Nuvem
1. **Atualizar `Constants.BASE_URL`**:
   - De: `http://192.168.2.14:8000/`
   - Para algo como: `https://api.seudominio.com/`
2. **Atualizar SSL Pinning (`AppModule.provideOkHttpClient`)**:
   - Hostname:
     - De: `"nexora.com"` (placeholder).
     - Para: `"api.seudominio.com"` (ou o domínio final).
   - SHA-256 do certificado:
     - Substituir `"sha256/AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="` pela impressão digital real do certificado público.
3. **Atualizar configurações de Pusher / Realtime** (se necessário):
   - Se o backend em nuvem usar app-id/chave/cluster diferentes, atualizar:
     - `Constants.PUSHER_APP_KEY`
     - `Constants.PUSHER_CLUSTER`
   - Alinhar com `.env` do Laravel.
4. **Atualizar qualquer URL absoluta usada em WebView**:
   - `WebViewScreen` usa `Constants.BASE_URL + "business/register"`.
   - Garantir que todas as rotas web funcionem no novo domínio.

#### 7.3. Rebuild e Distribuição
1. Após atualizar `Constants.kt` e pin de certificado:
   - Rodar novamente:
     - `./gradlew assembleRelease` (ou equivalente no Windows).
2. Validar assinatura APK e, se for o caso:
   - Publicar em loja (Google Play) ou distribuir internamente (MDM, etc.).

### 8. Checklist de Validação para Novo Ambiente de Hospedagem

#### 8.1. Checklist Backend / API
- [ ] Domínio público acessível (ex.: `https://api.seudominio.com`).
- [ ] Certificado SSL/TLS válido, cadeia de certificados completa.
- [ ] Rotas `api/mobile/*` respondendo corretamente:
  - [ ] `POST /api/mobile/login`
  - [ ] `POST /api/mobile/sync/pull`
  - [ ] `POST /api/mobile/sync/push`
  - [ ] `POST /api/mobile/sync/redeem`
  - [ ] `GET /api/mobile/dashboard`
- [ ] Rota `/business/register` acessível via navegador.
- [ ] Banco de dados migrado e consistente com o ambiente anterior.
- [ ] Fila/queue e jobs (`php artisan queue:work` ou equivalente) em execução quando necessário.

#### 8.2. Checklist Mobile – Configuração
- [ ] `Constants.BASE_URL` apontando para o novo domínio HTTPS.
- [ ] `certificatePinner` configurado com hostname e SHA-256 corretos.
- [ ] Chaves de Pusher (se usadas) alinhadas com o `.env` de produção.
- [ ] `google-services.json` configurado para o ambiente correto (se Firebase estiver em uso).
- [ ] APK de release gerado com keystore válida.

#### 8.3. Checklist Mobile – Testes Funcionais
- **Login e Autenticação**
  - [ ] Login com credenciais válidas funciona.
  - [ ] Mensagem de erro adequada para credenciais inválidas.
  - [ ] Mensagem de erro adequada para falta de conexão (verificação de rede ativa).

- **Registro (“Registre-se agora”)**
  - [ ] Badge na tela de login abre a tela de registro interna (WebView).
  - [ ] Fluxo completo de cadastro funciona na WebView.

- **Sincronização**
  - [ ] Pull sync baixa produtos, clientes, localizações.
  - [ ] Push sync envia vendas criadas no app e as marca como sincronizadas.
  - [ ] Em caso de erro de API, mensagens de erro são registradas/logadas apropriadamente.

- **Vendas / POS**
  - [ ] É possível adicionar itens ao carrinho, selecionar cliente e forma de pagamento.
  - [ ] Checkout só é permitido com conexão ativa.
  - [ ] Vendas aparecem corretamente na versão web.

- **Conectividade**
  - [ ] Sem conexão: login bloqueado com mensagem clara.
  - [ ] Sem conexão: checkout bloqueado com mensagem clara.
  - [ ] WorkManager só executa jobs de sync quando a rede está disponível.

- **Experiência de Usuário / UI**
  - [ ] Layouts, cores e elementos da versão mobile estão alinhados com o design web.
  - [ ] WebView carrega a versão responsiva da aplicação web com fidelidade visual.
  - [ ] Animações e transições funcionam sem travamentos perceptíveis.

### 9. Observações Finais
- O app mobile foi desenhado para ter:
  - **Mesmos módulos e privilégios** da versão web (login, dashboard, POS, sync, registro via WebView).
  - **Performance otimizada** via:
    - Cache e persistência local (Room).
    - Sincronização incremental.
    - Bloqueio de operações críticas sem rede (evitando inconsistências).
- Para qualquer novo ambiente (staging, produção na nuvem, white-label, etc.), a migração se resume principalmente a:
  1. Configurar corretamente o backend (URL, SSL, DB, filas).
  2. Atualizar `Constants.BASE_URL` e SSL pinning no app.
  3. Regerar e distribuir o APK de release.

