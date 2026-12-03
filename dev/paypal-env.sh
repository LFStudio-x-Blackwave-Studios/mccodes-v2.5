# Sourced by reset.sh and run_all.sh. MCC_PAYPAL_MOCK=1 adds the fake PayPal (compose.paypal.yml)
# at .250 of the pinned subnet and points www.paypal.com / ipnpb.paypal.com in the web container at it.
if [ "${MCC_PAYPAL_MOCK:-0}" = 1 ]; then
  _sub=${MCC_SUBNET:-10.250.67.0/24}
  export MCC_PAYPAL_IP=${MCC_PAYPAL_IP:-${_sub%.*}.250}
  export COMPOSE_FILE=compose.yml:compose.paypal.yml
  mkdir -p out/paypal && chmod 777 out/paypal
  rm -f out/paypal/ipn.log && echo VERIFIED > out/paypal/mode
fi
