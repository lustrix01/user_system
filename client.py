import requests

BASE_URL = "http://localhost:8080/user-api/api.php"

def send_request(action, username="", password=""):
    data = {
        "action": action,
        "username": username,
        "password": password
    }

    response = requests.post(BASE_URL, data=data)
    return response.json()

def register():
    u = input("Username: ")
    p = input("Password: ")
    print(send_request("register", u, p))

def login():
    u = input("Username: ")
    p = input("Password: ")
    print(send_request("login", u, p))

def get_users():
    print(send_request("get_users"))

while True:
    print("\n1 Register\n2 Login\n3 View Users\n4 Exit")
    choice = input("Choice: ")

    if choice == "1":
        register()
    elif choice == "2":
        login()
    elif choice == "3":
        get_users()
    else:
        break