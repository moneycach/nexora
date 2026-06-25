import { device } from 'detox';

describe('Login Flow', () => {
  beforeAll(async () => {
    await device.launchApp();
  });

  beforeEach(async () => {
    await device.reloadReactNative();
  });

  it('should have login screen', async () => {
    await expect(element(by.text('Nexora'))).toBeVisible();
    await expect(element(by.text('Entre para continuar'))).toBeVisible();
  });

  it('should show error on invalid login', async () => {
    await element(by.label('Usuário')).typeText('wronguser');
    await element(by.label('Senha')).typeText('wrongpass');
    await element(by.text('Entrar')).tap();
    await expect(element(by.text('Credenciais inválidas'))).toBeVisible(); // Assuming backend returns this
  });

  it('should login successfully', async () => {
    await element(by.label('Usuário')).typeText('admin');
    await element(by.label('Senha')).typeText('password');
    await element(by.text('Entrar')).tap();
    await expect(element(by.text('Nexora Dashboard'))).toBeVisible();
  });
});
