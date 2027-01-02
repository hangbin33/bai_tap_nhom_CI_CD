import time
import unittest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://127.0.0.1:8000"
VALID_USER = "030240240049"
VALID_EMAIL = "030240240049@example.com"  # Đổi theo email thật nếu có
VALID_PASS = "Lab@12345"                # Đổi theo mật khẩu thật của tài khoản


class TestLoginTV4(unittest.TestCase):
    def setUp(self):
        options = webdriver.ChromeOptions()
        self.driver = webdriver.Chrome(options=options)
        self.driver.maximize_window()
        self.wait = WebDriverWait(self.driver, 10)
        self.driver.get(f"{BASE_URL}/login")

    def tearDown(self):
        self.driver.quit()

    def get_elements(self):
        user_input = self.driver.find_element(By.NAME, "login")
        pass_input = self.driver.find_element(By.NAME, "password")
        submit_btn = self.driver.find_element(By.CSS_SELECTOR, "button[type='submit']")
        return user_input, pass_input, submit_btn

    def test_LG01_empty_username(self):
        _, pass_input, submit_btn = self.get_elements()
        pass_input.send_keys(VALID_PASS)
        submit_btn.click()
        time.sleep(1)
        self.assertIn("Vui lòng nhập thông tin username", self.driver.page_source)

    def test_LG02_empty_password(self):
        user_input, _, submit_btn = self.get_elements()
        user_input.send_keys(VALID_USER)
        submit_btn.click()
        time.sleep(1)
        self.assertIn("Vui lòng nhập thông tin password", self.driver.page_source)

    def test_LG03_both_empty(self):
        _, _, submit_btn = self.get_elements()
        submit_btn.click()
        time.sleep(1)
        page = self.driver.page_source
        self.assertIn("Vui lòng nhập thông tin username", page)
        self.assertIn("Vui lòng nhập thông tin password", page)

    def test_LG04_username_50_chars(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys("a" * 50)
        pass_input.send_keys(VALID_PASS)
        submit_btn.click()
        time.sleep(1)
        self.assertNotIn("Username có nhiều nhất 50 ký tự", self.driver.page_source)

    def test_LG05_username_51_chars(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys("a" * 51)
        pass_input.send_keys(VALID_PASS)
        submit_btn.click()
        time.sleep(1)
        self.assertIn("Username có nhiều nhất 50 ký tự", self.driver.page_source)

    def test_LG06_password_50_chars(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys("p" * 50)
        submit_btn.click()
        time.sleep(1)
        self.assertNotIn("Password có nhiều nhất 50 ký tự", self.driver.page_source)

    def test_LG07_password_51_chars(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys("p" * 51)
        submit_btn.click()
        time.sleep(1)
        self.assertIn("Password có nhiều nhất 50 ký tự", self.driver.page_source)

    def test_LG08_wrong_username(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys("user_khong_ton_tai_999")
        pass_input.send_keys("123456")
        submit_btn.click()
        time.sleep(1)
        self.assertIn("Thông tin đăng nhập không hợp lệ.", self.driver.page_source)

    def test_LG09_wrong_password(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys("sai_mat_khau_999")
        submit_btn.click()
        time.sleep(1)
        self.assertIn("Thông tin đăng nhập không hợp lệ.", self.driver.page_source)

    def test_LG10_valid_login_button(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys(VALID_PASS)
        submit_btn.click()
        self.wait.until(EC.url_contains("/dashboard"))
        self.assertIn("/dashboard", self.driver.current_url)

    def test_LG11_valid_login_enter(self):
        user_input, pass_input, _ = self.get_elements()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys(VALID_PASS)
        pass_input.send_keys(Keys.RETURN)
        self.wait.until(EC.url_contains("/dashboard"))
        self.assertIn("/dashboard", self.driver.current_url)

    def test_LG12_password_masked(self):
        _, pass_input, _ = self.get_elements()
        self.assertEqual(pass_input.get_attribute("type"), "password")

    def test_LG13_password_not_exposed(self):
        secret = "SecretPassword123!"
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys(secret)
        submit_btn.click()
        time.sleep(1)
        self.assertNotIn(secret, self.driver.current_url)
        self.assertNotIn(secret, self.driver.page_source)

    def test_LG14_remember_me_cookie(self):
        user_input, pass_input, submit_btn = self.get_elements()
        remember_checkbox = self.driver.find_element(By.NAME, "remember")
        if not remember_checkbox.is_selected():
            remember_checkbox.click()
        user_input.send_keys(VALID_USER)
        pass_input.send_keys(VALID_PASS)
        submit_btn.click()
        self.wait.until(EC.url_contains("/dashboard"))
        cookies = self.driver.get_cookies()
        remember_cookie = [c for c in cookies if "remember" in c["name"].lower()]
        self.assertTrue(len(remember_cookie) > 0, "Không tìm thấy cookie Ghi nhớ đăng nhập!")

    def test_LG15_valid_login_email(self):
        user_input, pass_input, submit_btn = self.get_elements()
        user_input.send_keys(VALID_EMAIL)
        pass_input.send_keys(VALID_PASS)
        submit_btn.click()
        self.wait.until(EC.url_contains("/dashboard"))
        self.assertIn("/dashboard", self.driver.current_url)


if __name__ == "__main__":
    unittest.main(verbosity=2)