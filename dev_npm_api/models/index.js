const { Sequelize } = require("sequelize");
const DB_HOST = process.env.DBHostNameMysql;
const DB_NAME = process.env.DBNameMysql;
const DB_USER = process.env.DBUserNameMysql;
const DB_PASSWORD = process.env.DBPasswordMysql;
let sequelize = null;
//  logging: console.log,
sequelize = new Sequelize(DB_NAME, DB_USER, DB_PASSWORD, {
  dialect: "mysql",
  define: {
    charset: 'utf8mb4',
    collate: 'utf8mb4_unicode_ci',
  },
  host: DB_HOST,
  port: "3306",
  logging:false,
  dialectOptions: {
    //	useUTC: true
  },
  // timezone: "+05:30",
  pool: {
    max: 5,
    min: 0,
    idle: 10000,
    // @note https://github.com/sequelize/sequelize/issues/8133#issuecomment-359993057
    acquire: 100 * 1000,
  },
});

(async function(){
  try {
    await sequelize.authenticate();
    console.log('Connection has been established successfully.');
  } catch (error) {
    console.error('Unable to connect to the database:', error);
  }
})();

const modelDefiners = [
  require("./stage.model"),
  require("./calling.model"),
  require("./room.model"),
  require("./roomUsers.model"),
];

for (const modelDefiner of modelDefiners) {
  modelDefiner(sequelize)
}

module.exports = {
   sequelize:sequelize
}


