#include <WiFi.h>
#include <HTTPClient.h>
#include <SPI.h>
#include <MFRC522.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>

// ================= WIFI =================
const char* ssid = "uwase";
const char* password = "123456789";

// ================= SERVER =================
String serverURL = "http://192.168.137.1/Uwase/attendance.php?uid=";

// ================= RFID =================
#define SS_PIN 5
#define RST_PIN 27
MFRC522 mfrc522(SS_PIN, RST_PIN);

// ================= OLED =================
#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, -1);

// ================= OUTPUT =================
#define BUZZER 25
#define GREEN_LED 26
#define RED_LED 33

// ================= BUZZER (LEDC SAFE) =================
#define BUZZER_RESOLUTION 8

// ================= NOTES =================
#define NOTE_C 523
#define NOTE_D 587
#define NOTE_E 659
#define NOTE_F 698
#define NOTE_G 784
#define NOTE_A 880

// ================= PROTOTYPES =================
void sendToServer(String uid);
void successAction(String payload);
void errorAction(String payload);
void showMessage(String l1, String l2);

void playTone(int freq, int duration);
void beepCheckIn();
void beepCheckOut();
void beepError();

// ================= SETUP =================
void setup() {
  Serial.begin(115200);

  pinMode(GREEN_LED, OUTPUT);
  pinMode(RED_LED, OUTPUT);

  digitalWrite(RED_LED, HIGH);

  // BUZZER INIT (ESP32 SAFE)
  ledcAttach(BUZZER, 1000, BUZZER_RESOLUTION);

  // WIFI
  WiFi.begin(ssid, password);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nConnected to WiFi");

  // RFID
  SPI.begin();
  mfrc522.PCD_Init();

  // OLED
  if (!display.begin(SSD1306_SWITCHCAPVCC, 0x3C)) {
    Serial.println("OLED ERROR");
    while (true);
  }

  showMessage("System Ready", "Scan Card");
}

// ================= LOOP =================
void loop() {

  if (!mfrc522.PICC_IsNewCardPresent()) return;
  if (!mfrc522.PICC_ReadCardSerial()) return;

  String uid = "";

  for (byte i = 0; i < mfrc522.uid.size; i++) {
    uid += String(mfrc522.uid.uidByte[i], HEX);
  }

  uid.toUpperCase();

  Serial.println("UID: " + uid);

  sendToServer(uid);

  delay(2000);
}

// ================= SERVER =================
void sendToServer(String uid) {

  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  String url = serverURL + uid;

  Serial.println("Sending: " + url);

  http.begin(url);

  int httpCode = http.GET();

  if (httpCode > 0) {

    String payload = http.getString();

    Serial.println(payload);

    if (payload.indexOf("\"status\":\"success\"") != -1 ||
        payload.indexOf("\"status\":\"info\"") != -1) {
      successAction(payload);
    } else {
      errorAction(payload);
    }

  } else {
    errorAction("HTTP ERROR");
  }

  http.end();
}

// ================= SUCCESS =================
void successAction(String payload) {

  digitalWrite(GREEN_LED, HIGH);
  digitalWrite(RED_LED, LOW);

  if (payload.indexOf("Check-in") != -1) {
    beepCheckIn();
    showMessage("CHECK IN", "SUCCESS");
  } 
  else if (payload.indexOf("Check-out") != -1) {
    beepCheckOut();
    showMessage("CHECK OUT", "SUCCESS");
  } 
  else {
    beepCheckIn();
    showMessage("ALREADY", "RECORDED");
  }

  delay(2000);

  digitalWrite(GREEN_LED, LOW);
  digitalWrite(RED_LED, HIGH);
}

// ================= ERROR =================
void errorAction(String payload) {

  digitalWrite(GREEN_LED, LOW);
  digitalWrite(RED_LED, HIGH);

  beepError();

  showMessage("ERROR", "TRY AGAIN");
}

// ================= OLED =================
void showMessage(String l1, String l2) {

  display.clearDisplay();
  display.setTextSize(1);
  display.setTextColor(WHITE);

  display.setCursor(0, 20);
  display.println(l1);

  display.setCursor(0, 40);
  display.println(l2);

  display.display();
}

// ================= SOUND SYSTEM =================
void playTone(int freq, int duration) {
  ledcWriteTone(BUZZER, freq);
  delay(duration);
  ledcWriteTone(BUZZER, 0);
  delay(50);
}


void beepCheckIn() {
  playTone(NOTE_C, 150);
  playTone(NOTE_E, 150);
  playTone(NOTE_G, 250);
}


void beepCheckOut() {
  playTone(NOTE_G, 150);
  playTone(NOTE_E, 150);
  playTone(NOTE_C, 300);
}


void beepError() {
  playTone(NOTE_C, 200);
  playTone(NOTE_C, 200);
}
