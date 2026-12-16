# LoyaltyLion for Magento 2

Connects a Magento 2 or Adobe Commerce store (self-hosted or on Adobe's cloud) to a LoyaltyLion loyalty program.
Magento 2.4.4 and later, PHP 8.1 and later.

## What the module does

- **Tells LoyaltyLion about orders and customers.** A change to an order or a customer is noted in the
  `loyaltylion_outbox` table in the same save. A cron job each minute reads the order or customer as it is then and
  sends it to LoyaltyLion, and retries until it is accepted. An order goes with its lines, its amounts in the base
  currency and the IP address it was placed from. Adding a free product to the cart, and placing an order that holds
  one, wait on LoyaltyLion to check it, and the order confirmation page sends its order straight away; each of these
  calls gives up after three seconds.
- **Waits for a new account's email to be confirmed, where the store asks for that.** LoyaltyLion gives a new
  account the points its email address earned as a guest. With "Require Emails Confirmation" on (Stores >
  Configuration > Customers > Customer Configuration > Create New Account Options), the module tells LoyaltyLion
  about a registration only once the shopper has confirmed the address, so nobody collects another person's points
  by registering their address. We recommend turning it on. With it off, a registration is sent straight away.
- **Shows the loyalty program on the storefront.** Every page loads LoyaltyLion's SDK and signs the shopper in to
  it. It works on Luma and on Hyvä. A headless storefront reads the same signed proof from GraphQL
  (`customer { loyaltylion_auth { customer_id email date token } }`).
- **Serves the loyalty page** once the merchant creates it in LoyaltyLion, which turns it on through the module at
  the address they chose there (or under Stores > Configuration > LoyaltyLion). It is off until then. A website
  already connected when the store upgraded keeps the page it had.
- **Puts a claimed free product in the cart** at no charge, if the website turns that on. The SDK reads the cart
  wherever it is shown, for the Cart rewards block and points estimates.
- **Makes room for LoyaltyLion on the checkout's payment step**, where members can redeem points and apply rewards,
  if the website turns that on ("Show LoyaltyLion on the checkout's payment step", on by default). The SDK draws
  the block there, set up in LoyaltyLion. On the cart page the block places itself, so the module adds nothing.
- **Lets LoyaltyLion create reward codes in the store**, through the "LoyaltyLion" integration it registers
  (System > Integrations).
- **Gives a tier's members their discount.** LoyaltyLion keeps each member's tier in the module's
  `loyaltylion_tier_entitlement` table, which only the module's REST route writes, and creates a cart price rule
  with the module's "LoyaltyLion tier ID is one of" condition. Customers stay in their own customer groups. A
  member's entitlement stays until LoyaltyLion changes or removes it. The condition sits in a group of its own beside
  "Subtotal less than 0", a line that is never true, so the rule gives nobody a discount once the module is disabled
  or removed; the module refuses to switch on a rule that has the condition anywhere else. LoyaltyLion also writes the tier's name to the `loyaltylion_tier` customer
  attribute, for display and filtering only.
- **Sends each customer's tags.** The "LoyaltyLion tags" field on a customer holds their tags, separated by commas.
  LoyaltyLion keeps them as it keeps a Shopify store's customer tags, for conditional tiers and customer filters. An
  admin sets it on the customer's page or in the Customers grid, and the REST API, an import or another system can
  set the `loyaltylion_tags` attribute too.
- **Hears of a change to a customer however it was made.** Triggers on the customer tables note every change,
  including one an import or direct SQL makes without an event the module could hear, and a cron job in the
  `loyaltylion` group queues those customers each minute. They are sent after every other waiting change, so an
  import of thousands of customers never holds up an order; a small import reaches LoyaltyLion within a few minutes.
  A customer whose current state LoyaltyLion already has isn't sent again. When LoyaltyLion first meets a customer
  through their order, the module sends the customer as well, so their tags and group arrive with it.

The module draws no loyalty UI of its own and holds no rules about points or rewards.

## Connecting a website

Each Magento website connects to one LoyaltyLion site. Under Stores > Configuration > LoyaltyLion, at website
scope, set:

| Setting | Where to find it in LoyaltyLion |
| --- | --- |
| Site ID | The number after `/sites/` in the address bar |
| Site token | Settings > General |
| API key | An API key with the `write_orders`, `write_customers` and `read_customers` scopes |
| SDK secret token | Settings > General, "SDK secret token" |

The module's cron jobs run in a group of their own, `loyaltylion`. A crontab that runs `bin/magento cron:run` without
`--group`, as `bin/magento cron:install` sets it up, runs it. A crontab that runs named groups only needs
`bin/magento cron:run --group=loyaltylion` every minute as well, or nothing is sent. While cron runs the store's other
jobs but not this group, and something waits to be sent, the admin shows a system message that says so.

Every call the module makes to LoyaltyLion names the website it is sent for, in the `X-LoyaltyLion-Magento-Website`
header. LoyaltyLion refuses a Site ID that belongs to another website of the store, and that website's changes are
held until its Site ID is put right.

### Upgrading from 1.x

Module 1.x connected a website with a token and secret. After upgrading, the storefront keeps working on those.
Orders and customers wait in the outbox until the website has its Site ID and API key. Entering the SDK secret
token replaces the 1.x secret that signs shoppers in. The Magento admin shows a system message naming the websites
that still need any of the three. The upgrade encrypts the 1.x secret, and saving a website's new settings removes
it.

The upgrade also changes what the LoyaltyLion integration may access, so Magento deletes it and registers it again
with the status Reset. LoyaltyLion's calls to the store are refused until someone approves it again: under
System > Extensions > Integrations, select Activate next to LoyaltyLion and allow access, then connect the store in
the LoyaltyLion window that opens. Until then the admin shows a system message that says so.

Going back to 1.x is not supported. Module 1.x reads its secret as plain text, so once the upgrade has encrypted or
removed it, 1.x can't sign shoppers in or send orders until the secret is entered again in its settings. Orders and
customers still waiting in the outbox are not sent, and tier discount rules give no discount.

## Looking after it

- Removing the module with `bin/magento module:uninstall --remove-data Loyaltylion_Core` removes its data too: the
  outbox, its record of used rewards, the members' tier entitlements, its record of what each customer was last sent
  as, its triggers on the customer tables, its settings, the `loyaltylion_tier` and `loyaltylion_tags` customer
  attributes and the LoyaltyLion integration. Tier discount rules stay but give no discount, and Magento logs an
  error each time it loads one without the module: delete them or switch them off.
- `bin/magento loyaltylion:outbox:send` sends what is waiting now and prints what is left:
  `waiting`, `parked` and `oldest_waiting_at`.
- A row is **waiting** until LoyaltyLion accepts it, and is retried after one minute, then two, four, and so on up
  to six hours, for as long as it takes. A row is **held** while the loyalty program has not launched or
  LoyaltyLion refuses the website's Site ID or API key, and is tried again every 15 minutes. A row is **parked**
  when LoyaltyLion refuses that order or customer itself; `last_error` gives the status it was answered with and
  why, and it is sent again if the order or customer changes.
- Every `setup:upgrade` queues all parked rows again, since a new version may send an order or customer
  differently. Saving a website's LoyaltyLion settings queues its parked rows again, except those LoyaltyLion
  answered 404 or 422, which are about the order or customer itself. After any other fix,
  `bin/magento loyaltylion:outbox:retry-parked` queues every parked row again (`--website <id>` for one website).
- The admin shows a system message while LoyaltyLion refuses a website's Site ID or API key, or while any row is
  parked, to admins who may change the LoyaltyLion settings. A refusal's reason is in `var/log/system.log`.
- To point a store at another LoyaltyLion environment:
  `bin/magento config:set loyaltylion/connection/api_host <host>`, `loyaltylion/connection/sdk_host <host>`,
  `loyaltylion/connection/sdk_static_host <host>` and `loyaltylion/connection/platform_host <host>`.

## Its database tables

- `loyaltylion_outbox`: the orders and customers whose latest state LoyaltyLion has not been sent yet, one row
  each. It grows while the store can't reach LoyaltyLion and shrinks as rows are sent;
  `bin/magento loyaltylion:outbox:send` prints how many rows wait and are parked and how old the oldest is.
- `loyaltylion_used_claim`: the reward claims a cart has placed an order with, so another cart can't use a claim
  before LoyaltyLion has that order.
- `loyaltylion_tier_entitlement`: each member's LoyaltyLion tier on each website, which their tier discount
  follows. It holds one small row for each member in a tier.
- `loyaltylion_sent_customer`: a hash of the state each customer was last sent to LoyaltyLion in, one small row for
  each customer sent.
- `loyaltylion_customer_changes_cl`: the customers the triggers saw change. The module's cron job clears what it has
  queued.

## Working on the module

1. PHP 8.1 or later and Composer; `composer install`
2. Lint: `./vendor/bin/phpcs -ns .`
3. Tests: `./vendor/bin/phpunit Test/`

`view/frontend/templates/sdk.phtml` holds LoyaltyLion's SDK loader snippet. Replace it whole from LoyaltyLion's
developer documentation when it changes there; don't edit it in place.

## Releasing

1. Raise the version in `composer.json`
2. Build a zip with `make zip`
3. Submit it at https://developer.magento.com/extensions/ with the same version
