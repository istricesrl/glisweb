/*
 * libreria per il pagamento con PayPal Advanced Checkout lato browser
 *
 * Questo script rende nella pagina di riepilogo del carrello i bottoni PayPal e, se il conto e' abilitato, i campi
 * carta ospitati da PayPal ( Hosted Fields ), e guida il pagamento fino al redirect sulla pagina di esito. Non definisce
 * funzioni: viene eseguito appena caricato, e presuppone che l'SDK di PayPal sia gia' stato caricato e che la pagina
 * contenga gli elementi su cui lavora.
 *
 * flusso di pagamento
 * -------------------
 * 1. il template carica l'SDK da https://www.paypal.com/sdk/js con components=buttons,hosted-fields, passandogli il
 *    client-id ( ecommerce.profile.provider['paypal-advanced'].client_id ) e, in data-client-token, il client token
 *    generato lato server da paypalAdvancedGetClientToken() ( etc.client_token ), poi carica questo script;
 * 2. creazione dell'ordine: al clic sul bottone PayPal ( createOrder di paypal.Buttons ) o all'invio del form carta
 *    ( createOrder di paypal.HostedFields ) lo script fa una POST a /api/4170.ecommerce/paypal.advanced.order, che crea
 *    l'ordine su PayPal per l'importo del carrello in sessione e risponde con { id }; l'id viene restituito all'SDK;
 * 3. approvazione: con il bottone l'acquirente approva nella finestra di PayPal; con la carta lo script chiama
 *    cardFields.submit() con contingencies SCA_ALWAYS, cioe' chiede sempre il 3D Secure, e l'SDK risolve con un payload
 *    { orderId, liabilityShift };
 * 4. capture: lo script chiama /api/4170.ecommerce/paypal.advanced.capture?id=<id ordine>, che incassa l'ordine su
 *    PayPal, esegue i controller di successo o di fallimento del checkout e risponde col JSON di PayPal piu' la chiave
 *    return ( URL della pagina di ritorno o di errore );
 * 5. esito: lo script fa il redirect su return_url, se definita, altrimenti sul return della risposta, aggiungendo
 *    ?idOrdine=<id ordine>.
 *
 * configurazione
 * --------------
 * Lo script non legge credenziali: client-id e client token arrivano all'SDK dal tag script del template. L'unica
 * variabile globale che legge e' return_url, facoltativa, scritta dal template prima dello script: se esiste e non e'
 * vuota prevale sul return restituito dall'API di capture, anche quando la capture e' fallita.
 *
 * elementi della pagina
 * ---------------------
 * #paypal-button-container       contenitore dei bottoni PayPal
 * #card-form                     form dei campi carta, intercettato sull'evento submit
 * #card-number, #cvv,
 * #expiration-date               contenitori dei campi carta ospitati
 *
 * chi usa questo script
 * ---------------------
 * Lo includono i template del modulo 4170.ecommerce _athena/ecommerce.carrello.html, _lydia/carrello.riepilogo.html e
 * _minerva/app.carrello.riepilogo.html. Gli URL delle API sono fissi sul modulo 4170: il modulo F030.pagamenti ha API
 * paypal.advanced.order e paypal.advanced.capture proprie, che questo script non chiama.
 *
 * NOTA problemi noti, non corretti in questo file:
 * - gli URL delle API partono dalla radice del dominio ( /api/... ) senza site.root, quindi non funzionano su un
 *   deploy installato in una sottocartella;
 * - se l'SDK non e' caricato ( p.es. client token vuoto ) paypal non e' definito e lo script si ferma con un errore;
 *   se HostedFields e' disponibile ma nella pagina manca #card-form, querySelector restituisce null e addEventListener
 *   lancia un errore;
 * - nel ramo carta la capture e' una GET ( fetch senza method ), nel ramo bottone una POST;
 * - nel ramo carta, il caso "NO" usa hostedFields, che non e' definito ( la variabile e' cardFields ): lancia un
 *   ReferenceError, che finisce nel catch con l'alert "Payment could not be captured!";
 * - nel ramo carta, il caso default ( liabilityShift assente o UNKNOWN, cioe' 3D Secure non riuscito ) non fa niente
 *   e non avvisa l'acquirente;
 * - nel ramo carta resta un alert( "ok" ) di debug prima del redirect;
 * - in onApprove la costante transaction non e' usata, e se l'API di capture risponde con un errore ( p.es. { error } )
 *   orderData.purchase_units non esiste: l'eccezione impedisce il redirect alla pagina di errore.
 *
 * riferimenti
 * -----------
 * https://developer.paypal.com/docs/checkout/advanced/integrate/
 * https://developer.paypal.com/docs/checkout/advanced/customize/3d-secure/sdk/
 *
 */

// https://developer.paypal.com/docs/checkout/advanced/integrate/
// https://github.com/paypal-examples/docs-examples/tree/main/advanced-integration

// bottoni PayPal: creazione dell'ordine al clic, capture e redirect dopo l'approvazione dell'acquirente
paypal
  .Buttons({
    // Sets up the transaction when a payment button is clicked
    createOrder: function (data, actions) {
//      return fetch("/api/orders", {
        return fetch("/api/4170.ecommerce/paypal.advanced.order", {
        method: "post",
        // use the "body" param to optionally pass additional order information
        // like product ids or amount
      })
        .then((response) => response.json())
        .then((order) => order.id);
    },
    // Finalize the transaction after payer approval
    onApprove: function (data, actions) {
//      return fetch(`/api/orders/${data.orderID}/capture`, {
      return fetch(`/api/4170.ecommerce/paypal.advanced.capture?id=${data.orderID}`, {
            method: "post",
      })
        .then((response) => response.json())
        .then((orderData) => {
          // Successful capture! For dev/demo purposes:
          console.log(
            "Capture result",
            orderData,
            JSON.stringify(orderData, null, 2)
          );
          const transaction = orderData.purchase_units[0].payments.captures[0];
//          alert(`Transaction ${transaction.status}: ${transaction.id}
//            See console for all available details
//          `);
          // When ready to go live, remove the alert and show a success message within this page. For example:
          // var element = document.getElementById('paypal-button-container');
          // element.innerHTML = '<h3>Thank you for your payment!</h3>';
          // Or go to another URL:  actions.redirect('thank_you.html');

          // TODO leggere l'URL di redirect dai dati e fare il redirect
          if( typeof return_url !== 'undefined' && return_url != '' ) {
            actions.redirect( return_url + `?idOrdine=${data.orderID}` );
          } else {
            actions.redirect( orderData.return + `?idOrdine=${data.orderID}` );
          }

        });
    },
  })
  .render("#paypal-button-container");

// per PayPal Advanced si veda https://developer.paypal.com/docs/checkout/advanced/integrate/ e https://developer.paypal.com/docs/checkout/advanced/customize/3d-secure/sdk/

// campi carta ospitati: solo se il conto PayPal e' abilitato all'Advanced Checkout e l'SDK ha ricevuto il client token
// If this returns false or the card fields aren't visible, see Step #1.
if (paypal.HostedFields.isEligible()) {
  let orderId;

  // Renders card fields
  paypal.HostedFields.render({
    // Call your server to set up the transaction
    createOrder: () => {
      return fetch("/api/4170.ecommerce/paypal.advanced.order", {
        method: 'post'
        // use the "body" param to optionally pass additional order information like
        // product ids or amount.
      })
      .then((res) => res.json())
      .then((orderData) => {
        orderId = orderData.id; // needed later to complete capture
        console.log('orderData --> ',orderData);
        return orderData.id
      })
    },
    styles: {
      '.valid': {
        color: 'green'
      },
      '.invalid': {
        color: 'red'
      }
    },
    fields: {
      number: {
        selector: "#card-number",
        placeholder: "4111 1111 1111 1111"
      },
      cvv: {
        selector: "#cvv",
        placeholder: "123"
      },
      expirationDate: {
        selector: "#expiration-date",
        placeholder: "MM/YY"
      }
    }
  }).then((cardFields) => {
   document.querySelector("#card-form").addEventListener("submit", (event) => {
      event.preventDefault();
      cardFields
        .submit({

          // Trigger 3D Secure authentication
          contingencies: ['SCA_ALWAYS'],
/*
          // Cardholder's first and last name
          cardholderName: document.getElementById("card-holder-name").value,
          // Billing Address
          billingAddress: {
            // Street address, line 1
            streetAddress: document.getElementById(
              "card-billing-address-street"
            ).value,
            // Street address, line 2 (Ex: Unit, Apartment, etc.)
            extendedAddress: document.getElementById(
              "card-billing-address-unit"
            ).value,
            // State
            region: document.getElementById("card-billing-address-state").value,
            // City
            locality: document.getElementById("card-billing-address-city")
              .value,
            // Postal Code
            postalCode: document.getElementById("card-billing-address-zip")
              .value,
            // Country Code
            countryCodeAlpha2: document.getElementById(
              "card-billing-address-country"
            ).value,
          },
*/
        })
/*
        .then(() => {
          fetch(`/api/4170.ecommerce/paypal.advanced.capture?id=${data.orderID}`, {
            method: "post",
          })
            .then((res) => res.json())
            .then((orderData) => {
              // Three cases to handle:
              //   (1) Recoverable INSTRUMENT_DECLINED -> call actions.restart()
              //   (2) Other non-recoverable errors -> Show a failure message
              //   (3) Successful transaction -> Show confirmation or thank you
              // This example reads a v2/checkout/orders capture response, propagated from the server
              // You could use a different API or structure for your 'orderData'
              var errorDetail =
                Array.isArray(orderData.details) && orderData.details[0];
              if (errorDetail && errorDetail.issue === "INSTRUMENT_DECLINED") {
                return actions.restart(); // Recoverable state, per:
                // https://developer.paypal.com/docs/checkout/integration-features/funding-failure/
              }
              if (errorDetail) {
                var msg = "Sorry, your transaction could not be processed.";
                if (errorDetail.description)
                  msg += "\n\n" + errorDetail.description;
                if (orderData.debug_id) msg += " (" + orderData.debug_id + ")";
                return alert(msg); // Show a failure message
              }
              // Show a success message or redirect
              alert("Transaction completed!");
            });
        })
*/
        .then(function (payload) {

          /** sample payload
          * {
          * "orderId": "0BS14434UR665304G",
          * "liabilityShift":  Possible,
          * }
          */

          // Needed only when 3D Secure contingency applied
/*
          if (payload.liabilityShift === "POSSIBLE") {
              // 3D Secure passed successfully
          }

          if (payload.liabilityShift) {
              // Handle buyer confirmed 3D Secure successfully
          }
*/
          console.log( 'payload --> ', payload );

          // esito del 3D Secure: POSSIBLE vuol dire autenticazione riuscita e si procede alla capture,
          // NO vuol dire che il 3D Secure non e' stato completato e si svuotano i campi carta
          // NOTA nel caso "NO" hostedFields non e' definito ( la variabile e' cardFields ): lancia un ReferenceError
          switch (payload.liabilityShift) {

            case "POSSIBLE":
                // Handle no 3D Secure contingency passed scenario
                return fetch("/api/4170.ecommerce/paypal.advanced.capture?id=" + payload.orderId).then(function(res) {
                    return res.json();
                }).then(function(data) {
                    console.log("data->", data);
                    alert("ok"); //id status=completed
                    if( typeof return_url !== 'undefined' && return_url != '' ) {
                      window.location.href = return_url + `?idOrdine=${payload.orderId}`;
                    } else {
                      window.location.href = data.return + `?idOrdine=${payload.orderId}`;
                    }
                    return data.id;
                });

                break;

            case "NO": // esempio !
                hostedFields.clear('number', function(clearErr) {
                    if (clearErr) {
                        console.error(clearErr);
                    }
                });

                hostedFields.clear('cvv', function(clearErr) {
                    if (clearErr) {
                        console.error(clearErr);
                    }
                });

                hostedFields.clear('expirationDate', function(clearErr) {
                    if (clearErr) {
                        console.error(clearErr);
                    }
                });

                break;

            default:

                //undefined,Unknown

                break;

          }

        })
/*
        .then( ( data ) => {

          console.log( 'data --> ', data );

          if( typeof return_url !== 'undefined' && return_url != '' ) {
            actions.redirect( return_url + `?idOrdine=${payload.orderId}` );
          } else {
            actions.redirect( data.return + `?idOrdine=${payload.orderId}` );
          }

        })
*/
        .catch((err) => {
          alert("Payment could not be captured! " + JSON.stringify(err));
        });
    });

  });

} else {
  // Hides card fields if the merchant isn't eligible
  // document.querySelector("#card-form").style = 'display: none';
}
