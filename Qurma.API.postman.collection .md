{
  "info": {
    "name": "Qurma API (Sisi Penabung)",
    "description": "Koleksi sesuai API Contract Qurma v1.1. Ubah variabel base_url ke alamat server. Jalankan Register atau Login dulu, token otomatis tersimpan.",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "auth": {
    "type": "bearer",
    "bearer": [
      {
        "key": "token",
        "value": "{{token}}",
        "type": "string"
      }
    ]
  },
  "variable": [
    {
      "key": "base_url",
      "value": "http://127.0.0.1:8000/api"
    },
    {
      "key": "token",
      "value": ""
    },
    {
      "key": "saving_id",
      "value": "1"
    }
  ],
  "item": [
    {
      "name": "Program",
      "item": [
        {
          "name": "Program (publik)",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/program",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "program"
              ]
            },
            "description": "Paket, harga, dan batas program. price_status=draft berarti harga belum disetujui Direktur.",
            "auth": {
              "type": "noauth"
            }
          },
          "response": []
        }
      ]
    },
    {
      "name": "Autentikasi",
      "item": [
        {
          "name": "Register",
          "request": {
            "method": "POST",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              },
              {
                "key": "Content-Type",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/auth/register",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "auth",
                "register"
              ]
            },
            "description": "Dibatasi 5 percobaan per menit. terms_accepted harus true. Token otomatis disimpan ke variabel {{token}}.",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"name\": \"Budi Santoso\",\n  \"email\": \"budi@mail.com\",\n  \"phone\": \"081234567890\",\n  \"password\": \"rahasia123\",\n  \"password_confirmation\": \"rahasia123\",\n  \"terms_accepted\": true,\n  \"sedekah_transfer_consent\": true,\n  \"terms_version\": \"v1.0\",\n  \"terms_accepted_at\": \"2026-12-03T10:00:00+07:00\"\n}",
              "options": {
                "raw": {
                  "language": "json"
                }
              }
            },
            "auth": {
              "type": "noauth"
            }
          },
          "response": [],
          "event": [
            {
              "listen": "test",
              "script": {
                "type": "text/javascript",
                "exec": [
                  "if (pm.response.code === 200 || pm.response.code === 201) {",
                  "  const j = pm.response.json();",
                  "  pm.collectionVariables.set('token', j.data.token);",
                  "}"
                ]
              }
            }
          ]
        },
        {
          "name": "Login",
          "request": {
            "method": "POST",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              },
              {
                "key": "Content-Type",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/auth/login",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "auth",
                "login"
              ]
            },
            "description": "Dibatasi 5 percobaan per menit. Token otomatis disimpan ke variabel {{token}}.",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"email\": \"budi@mail.com\",\n  \"password\": \"rahasia123\"\n}",
              "options": {
                "raw": {
                  "language": "json"
                }
              }
            },
            "auth": {
              "type": "noauth"
            }
          },
          "response": [],
          "event": [
            {
              "listen": "test",
              "script": {
                "type": "text/javascript",
                "exec": [
                  "if (pm.response.code === 200 || pm.response.code === 201) {",
                  "  const j = pm.response.json();",
                  "  pm.collectionVariables.set('token', j.data.token);",
                  "}"
                ]
              }
            }
          ]
        },
        {
          "name": "Profil saya (me)",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/auth/me",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "auth",
                "me"
              ]
            },
            "description": ""
          },
          "response": []
        },
        {
          "name": "Logout",
          "request": {
            "method": "POST",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/auth/logout",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "auth",
                "logout"
              ]
            },
            "description": ""
          },
          "response": []
        }
      ]
    },
    {
      "name": "Profil",
      "item": [
        {
          "name": "Ubah profil",
          "request": {
            "method": "PUT",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              },
              {
                "key": "Content-Type",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/user/profile",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "user",
                "profile"
              ]
            },
            "description": "",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"name\": \"Budi Santoso\",\n  \"email\": \"budi@mail.com\",\n  \"phone\": \"081234567890\"\n}",
              "options": {
                "raw": {
                  "language": "json"
                }
              }
            }
          },
          "response": []
        },
        {
          "name": "Ganti password",
          "request": {
            "method": "PUT",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              },
              {
                "key": "Content-Type",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/user/password",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "user",
                "password"
              ]
            },
            "description": "",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"current_password\": \"rahasia123\",\n  \"password\": \"baru12345\",\n  \"password_confirmation\": \"baru12345\"\n}",
              "options": {
                "raw": {
                  "language": "json"
                }
              }
            }
          },
          "response": []
        }
      ]
    },
    {
      "name": "Tabungan",
      "item": [
        {
          "name": "Mulai tabungan",
          "request": {
            "method": "POST",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              },
              {
                "key": "Content-Type",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/savings",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "savings"
              ]
            },
            "description": "package_code: standar | medium | premium. 403 kalau pendaftaran ditutup, 409 kalau sudah punya tabungan aktif.",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"package_code\": \"standar\",\n  \"start_month\": \"2026-12\",\n  \"tenor_months\": 6\n}",
              "options": {
                "raw": {
                  "language": "json"
                }
              }
            }
          },
          "response": [],
          "event": [
            {
              "listen": "test",
              "script": {
                "type": "text/javascript",
                "exec": [
                  "if (pm.response.code === 200 || pm.response.code === 201) {",
                  "  const j = pm.response.json();",
                  "  if (j.data && j.data.saving) pm.collectionVariables.set('saving_id', j.data.saving.id);",
                  "}"
                ]
              }
            }
          ]
        },
        {
          "name": "Tabungan saya",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/savings/current",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "savings",
                "current"
              ]
            },
            "description": ""
          },
          "response": [],
          "event": [
            {
              "listen": "test",
              "script": {
                "type": "text/javascript",
                "exec": [
                  "if (pm.response.code === 200 || pm.response.code === 201) {",
                  "  const j = pm.response.json();",
                  "  if (j.data && j.data.saving) pm.collectionVariables.set('saving_id', j.data.saving.id);",
                  "}"
                ]
              }
            }
          ]
        },
        {
          "name": "Dashboard",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/user/dashboard",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "user",
                "dashboard"
              ]
            },
            "description": ""
          },
          "response": []
        },
        {
          "name": "Jadwal dan riwayat setoran",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/savings/{{saving_id}}/deposits",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "savings",
                "{{saving_id}}",
                "deposits"
              ]
            },
            "description": ""
          },
          "response": []
        },
        {
          "name": "Daftar transaksi",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/transactions?sort=-paid_at&per_page=15&page=1",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "transactions"
              ],
              "query": [
                {
                  "key": "saving_id",
                  "value": "{{saving_id}}",
                  "disabled": true
                },
                {
                  "key": "month",
                  "value": "2027-02",
                  "disabled": true
                },
                {
                  "key": "from",
                  "value": "2026-11-01",
                  "disabled": true
                },
                {
                  "key": "to",
                  "value": "2027-05-31",
                  "disabled": true
                },
                {
                  "key": "sort",
                  "value": "-paid_at",
                  "disabled": false
                },
                {
                  "key": "per_page",
                  "value": "15",
                  "disabled": false
                },
                {
                  "key": "page",
                  "value": "1",
                  "disabled": false
                }
              ]
            },
            "description": "Parameter dengan tanda centang bisa diaktifkan di tab Params. sort: paid_at | -paid_at | amount | -amount."
          },
          "response": []
        }
      ]
    },
    {
      "name": "Persiapan dan Laporan",
      "item": [
        {
          "name": "Tracking persiapan qurban",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/savings/{{saving_id}}/fulfillment",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "savings",
                "{{saving_id}}",
                "fulfillment"
              ]
            },
            "description": ""
          },
          "response": []
        },
        {
          "name": "Shohibul report",
          "request": {
            "method": "GET",
            "header": [
              {
                "key": "Accept",
                "value": "application/json"
              }
            ],
            "url": {
              "raw": "{{base_url}}/savings/{{saving_id}}/report",
              "host": [
                "{{base_url}}"
              ],
              "path": [
                "savings",
                "{{saving_id}}",
                "report"
              ]
            },
            "description": "404 'Laporan belum tersedia' sebelum admin menekan Publish."
          },
          "response": []
        }
      ]
    }
  ]
}