Headless Todo

No UI
Only REST API and MCP server.
No Registeration. User will register from tinker manually.

Todo Table

- id
- Title (required)
- Due Date (nullable)
- Priority (enum low,medium,high) (nullable)
- user_id
- folder_id (nullable)


Folder Table

- id
- name
- user_id


AccessToken

- id
- user_id
- token
- expire (nullable)



Support RESET API

Header BarerToken will check with AccesToken table.

We can create token with php artistan generate:token [user_id] [never or date time | default never]

it will create token and add in AccessToken table.

Whatever request, will check access token with middleware. if expire or token not available , will denied request.


Support API

- Create Folder
- Folder List
- Rename Folder
- Delete Folder (all the todo list of folder_id will be null)
- Todo List under folder
- Todo List (folder = null)
- Todo List (with folder + folder = null)
- Create Todo
- Delete Todo
- Edit Todo
- Search Todo with Title
- Search Todo with Due Date3
- Search Todo with Priroty
- Search Todo with (Title + Due Date + Prioroty + folder_id)


All the Folder , Todo are show only base on the user_id (access token). All the request must include BarerToken. For the MCP , use phpSDK , https://github.com/modelcontextprotocol/php-sdk
