# Stellar Exchange

The **Helion Stellar Exchange** finances the hyperspace lanes, orbital shipyards and young colonies
of the universe. Each of your planets may open a **Planetary Savings Plan** (PSP) there and buy
shares of the *Stellar Lanes Company* with its metal, crystal and deuterium. The shares pay a daily
dividend to the planet.

The exchange exists only in universes where the administrator enabled it (*Stellar Exchange* in
the left menu). The administrator also sets how many PSPs a player may hold: from 1 to 9 (the
maximum number of planets), 3 by default.

## Rules

* **HXS index**: every 24 hours the closing bell sets the rate of the next session, drawn at
  random between **0.01 %** and **4.99 %**. The page shows the rate of the session and the time of
  the next close.
* **Dividends**: at each close, every account earns the rate of the session on its active shares
  (rounded down to whole units). The dividend is delivered to the storage of the account's planet;
  it is not limited by storage and is not reinvested.
* **Statement**: after each close you receive one message (category *operations reports*), in your
  language, listing the dividends of all your accounts and the index of the new session.
* **Settling shares**: shares bought after a close earn from the next close. Buying just before a
  close and selling just after it earns nothing.
* **Selling**: sell part or all of an account at any time, free of charge; settling shares are sold
  first. The resources go back to the account's planet. An emptied account is closed and frees a
  PSP slot.
* Closes run automatically like fleets: the first page loaded in the universe after the close
  time pays it, or the server's scheduled task (`install/stock-exchange.php`, every 5 minutes in
  the Docker images) when it runs first. When nobody played for several days, up to 7 missed closes are paid at once, each
  with its own rate.

## Using the page

* **Buy shares** from the current planet: enter the amounts (*all* fills in what the planet holds)
  and confirm. The first purchase opens the planet's PSP if you have a free slot. Moons cannot
  open a PSP.
* **Your portfolio** lists every account with its active shares, settling shares, expected dividend
  (estimate of the next close: active shares at the current rate) and the dividend received at the
  last payment, with a sell form per account. Settling shares show when they become active and
  pay their first dividend.

## Restrictions

* A colony holding a PSP cannot be abandoned: sell its shares first.
* When the administrator suspends the exchange, no dividend is paid and buying is closed, but you
  can still sell your shares. When it reopens, the first close comes 24 hours later.
* Deleting your player (or resetting the universe) closes the accounts without refund.
