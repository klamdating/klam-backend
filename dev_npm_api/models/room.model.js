const { DataTypes } = require('sequelize');
module.exports = (sequelize) => {
  const Room = sequelize.define(
    "rooms",
    {
      id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
        primaryKey: true,
        autoIncrement: true,
      },
	    user_id: {
        type: DataTypes.INTEGER(11).UNSIGNED,
	    	defaultValue: null,
      },
      total: {
        type: DataTypes.INTEGER(11),
	    	defaultValue: 1,
      },
      created_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
      updated_at: {
        type: DataTypes.DATE,
        defaultValue: DataTypes.NOW,
        allowNull: false,
      },
    },
    {
      engine: "InnoDB",
      charset: "utf8mb4",
      paranoid: true,
      timestamps: false,
    }
  );
  return Room;
};